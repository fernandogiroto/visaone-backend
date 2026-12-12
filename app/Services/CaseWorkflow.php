<?php

namespace App\Services;

use App\Models\CaseAssignment;
use App\Models\CaseDocument;
use App\Models\CaseStep;
use App\Models\ImmigrationCase;
use App\Models\User;
use App\Notifications\CaseAcceptedByAgent;
use App\Notifications\CaseOfferedToAgent;
use App\Notifications\ReceiptConfirmed;
use App\Notifications\StepReviewed;
use App\Notifications\StepSubmitted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Regras de negócio: distribuição de casos para agentes e fluxo de etapas.
 */
class CaseWorkflow
{
    public function __construct(private ProcessCatalog $catalog)
    {
    }

    /* ------------------------------------------------------------------
     | Distribuição de caso
     |------------------------------------------------------------------ */

    /**
     * Oferece o caso ao assessor padrão (config visaone.default_agent_email / default_agent_id).
     * Se ele já recebeu a oferta (recusou) ou não existe, oferece a um agente
     * aleatório que ainda não recebeu a oferta.
     */
    public function offerToAgent(ImmigrationCase $case): ?CaseAssignment
    {
        if ($case->agent_id !== null) {
            return null;
        }

        $alreadyOffered = $case->assignments()->pluck('agent_id');

        $available = User::query()
            ->where('role', User::ROLE_AGENT)
            ->whereNotIn('id', $alreadyOffered);

        $defaultEmail = config('visaone.default_agent_email');
        $defaultId = config('visaone.default_agent_id');

        $default = match (true) {
            filled($defaultEmail) => (clone $available)->where('email', $defaultEmail)->first(),
            filled($defaultId) => (clone $available)->whereKey($defaultId)->first(),
            default => null,
        };

        $agent = $default ?? $available->inRandomOrder()->first();

        if (! $agent) {
            $case->update(['status' => ImmigrationCase::STATUS_NO_AGENT]);

            return null;
        }

        $assignment = $case->assignments()->create([
            'agent_id' => $agent->id,
            'status' => CaseAssignment::OFFERED,
            'offered_at' => now(),
        ]);

        $case->update(['status' => ImmigrationCase::STATUS_WAITING_AGENT]);

        $agent->notify(new CaseOfferedToAgent($case));

        return $assignment;
    }

    public function declineOffer(CaseAssignment $assignment): ?CaseAssignment
    {
        $assignment->update([
            'status' => CaseAssignment::DECLINED,
            'responded_at' => now(),
        ]);

        return $this->offerToAgent($assignment->immigrationCase);
    }

    public function acceptOffer(CaseAssignment $assignment): ImmigrationCase
    {
        return DB::transaction(function () use ($assignment) {
            $case = $assignment->immigrationCase()->lockForUpdate()->first();

            if ($case->agent_id !== null) {
                throw ValidationException::withMessages([
                    'assignment' => ['Este caso já foi aceito por outro assessor.'],
                ]);
            }

            $assignment->update([
                'status' => CaseAssignment::ACCEPTED,
                'responded_at' => now(),
            ]);

            $case->assignments()
                ->where('id', '!=', $assignment->id)
                ->where('status', CaseAssignment::OFFERED)
                ->update(['status' => CaseAssignment::CLOSED, 'responded_at' => now()]);

            $case->update([
                'agent_id' => $assignment->agent_id,
                'status' => ImmigrationCase::STATUS_IN_PROGRESS,
                'accepted_at' => now(),
            ]);

            $this->ensureSteps($case);

            if ($case->client) {
                $case->client->notify(new CaseAcceptedByAgent($case));
            }

            return $case->fresh(['agent.agentProfile']);
        });
    }

    /* ------------------------------------------------------------------
     | Etapas
     |------------------------------------------------------------------ */

    public function ensureSteps(ImmigrationCase $case): void
    {
        foreach ($this->catalog->steps($case->visa_type) as $index => $step) {
            CaseStep::firstOrCreate(
                ['immigration_case_id' => $case->id, 'number' => $index + 1],
                ['step_key' => $step['key'], 'status' => CaseStep::PENDING],
            );
        }
    }

    /**
     * Cliente envia (ou reenvia, após rejeição) a etapa atual.
     * Enquanto ela está em análise, o cliente ainda pode alterar e atualizar o envio:
     * os dados novos substituem os anteriores (vale sempre o último envio).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile>  $files
     */
    public function submitStep(ImmigrationCase $case, int $number, array $data, array $files, User $by): CaseStep
    {
        $step = $this->catalog->step($case->visa_type, $number);

        if ($number !== $case->current_step) {
            throw ValidationException::withMessages([
                'step' => ['Esta etapa ainda não está liberada para envio.'],
            ]);
        }

        $caseStep = $case->steps()->where('number', $number)->firstOrFail();

        if (! in_array($caseStep->status, [CaseStep::PENDING, CaseStep::REJECTED, CaseStep::PARTIAL, CaseStep::SUBMITTED], true)) {
            throw ValidationException::withMessages([
                'step' => ['Esta etapa já foi analisada e não pode mais ser alterada.'],
            ]);
        }

        // já estava em análise: é uma atualização do envio
        $updated = $caseStep->status === CaseStep::SUBMITTED;

        return DB::transaction(function () use ($case, $caseStep, $step, $data, $files, $by, $number, $updated) {
            $caseStep->update([
                'status' => CaseStep::SUBMITTED,
                'data' => $data,
                'rejection_reason' => null,
                'submitted_at' => now(),
            ]);

            foreach ($files as $key => $file) {
                $this->storeDocument($case, $caseStep, $key, $file, $by);
            }

            if ($case->agent) {
                $case->agent->notify(new StepSubmitted($case, $number, $step['title'], $updated));
            }

            return $caseStep->fresh();
        });
    }

    /**
     * Rascunho: grava os dados e documentos da etapa atual sem enviar para análise
     * (status e notificações não mudam). Só enquanto a etapa estiver aberta para edição.
     */
    public function saveStepDraft(ImmigrationCase $case, int $number, array $data, array $files, User $by): CaseStep
    {
        if ($number !== $case->current_step) {
            throw ValidationException::withMessages([
                'step' => ['Esta etapa ainda não está liberada para edição.'],
            ]);
        }

        $caseStep = $case->steps()->where('number', $number)->firstOrFail();

        if (! in_array($caseStep->status, [CaseStep::PENDING, CaseStep::REJECTED, CaseStep::PARTIAL], true)) {
            throw ValidationException::withMessages([
                'step' => ['Esta etapa já foi enviada e aguarda análise do assessor.'],
            ]);
        }

        return DB::transaction(function () use ($case, $caseStep, $data, $files, $by) {
            $caseStep->update(['data' => $data]);

            foreach ($files as $key => $file) {
                $this->storeDocument($case, $caseStep, $key, $file, $by);
            }

            return $caseStep->fresh();
        });
    }

    /** Agente aprova ou rejeita a etapa enviada. */
    public function reviewStep(ImmigrationCase $case, int $number, bool $approve, ?string $reason, User $agent): CaseStep
    {
        $caseStep = $case->steps()->where('number', $number)->firstOrFail();

        if ($caseStep->status !== CaseStep::SUBMITTED) {
            throw ValidationException::withMessages([
                'step' => ['A etapa não está aguardando análise.'],
            ]);
        }

        $step = $this->catalog->stepForCase($case, $number);

        // Aprovar com campos/documentos obrigatórios faltando: aprova o que foi enviado,
        // mas a etapa continua aberta (parcial) e a próxima só é liberada quando estiver completa.
        $missing = $approve
            ? $this->catalog->missing($step, (array) ($caseStep->data ?? []), $caseStep->documents()->pluck('document_key')->all())
            : [];
        $partial = $approve && $missing !== [];

        return DB::transaction(function () use ($case, $caseStep, $step, $approve, $reason, $agent, $number, $partial, $missing) {
            $caseStep->update([
                'status' => $partial ? CaseStep::PARTIAL : ($approve ? CaseStep::APPROVED : CaseStep::REJECTED),
                'rejection_reason' => $approve ? null : $reason,
                // cópia do que foi revisado: no próximo envio, o assessor vê o que mudou
                'reviewed_data' => $caseStep->data,
                'reviewed_at' => now(),
                'reviewed_by' => $agent->id,
            ]);

            if ($approve && ! $partial) {
                $total = $this->catalog->stepCount($case->visa_type);

                if ($number >= $total) {
                    // última etapa aprovada: agora o cliente confirma quando receber o documento em mãos
                    $case->update(['status' => ImmigrationCase::STATUS_AWAITING_RECEIPT, 'current_step' => $total]);
                } else {
                    $case->update(['current_step' => $number + 1]);
                }
            }

            if ($case->client) {
                $case->client->notify(new StepReviewed($case, $number, $step['title'], $approve, $reason, $missing));
            }

            return $caseStep->fresh();
        });
    }

    /**
     * O cliente confirma que recebeu o documento final: o processo é concluído.
     * A foto/PDF do documento (opcional) fica na última etapa, como "final_document".
     */
    public function confirmReceipt(ImmigrationCase $case, User $client, string $receivedAt, ?UploadedFile $file): void
    {
        DB::transaction(function () use ($case, $client, $receivedAt, $file) {
            if ($file) {
                $last = $case->steps()->orderByDesc('number')->firstOrFail();
                $this->storeDocument($case, $last, 'final_document', $file, $client);
            }

            $case->update([
                'status' => ImmigrationCase::STATUS_COMPLETED,
                'completed_at' => now(),
                'received_at' => $receivedAt,
            ]);
        });

        $case->agent?->notify(new ReceiptConfirmed($case));
    }

    private function storeDocument(ImmigrationCase $case, CaseStep $caseStep, string $key, UploadedFile $file, User $by): CaseDocument
    {
        // Substitui o arquivo anterior do mesmo documento nesta etapa.
        $previous = $caseStep->documents()->where('document_key', $key)->get();
        foreach ($previous as $old) {
            Storage::disk('local')->delete($old->path);
            $old->delete();
        }

        $path = $file->storeAs(
            "cases/{$case->uuid}/steps/{$caseStep->number}",
            now()->format('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$file->extension(),
            'local',
        );

        return CaseDocument::create([
            'immigration_case_id' => $case->id,
            'case_step_id' => $caseStep->id,
            'document_key' => $key,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
            'uploaded_by' => $by->id,
        ]);
    }
}
