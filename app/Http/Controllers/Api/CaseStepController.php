<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CaseStep;
use App\Models\ImmigrationCase;
use App\Services\CasePresenter;
use App\Services\DocumentAutofillException;
use App\Services\DocumentAutofill;
use App\Services\CaseWorkflow;
use App\Services\ProcessCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaseStepController extends Controller
{
    /**
     * Cliente envia a etapa atual para análise (campos + documentos).
     * Pode enviar incompleta: campos e documentos obrigatórios não são exigidos;
     * o assessor decide se aprova ou pede o que falta.
     */
    public function submit(
        Request $request,
        ImmigrationCase $case,
        int $number,
        ProcessCatalog $catalog,
        CaseWorkflow $workflow,
        CasePresenter $presenter,
    ): JsonResponse {
        $data = $this->stepInput($request, $case, $number, $catalog);

        $workflow->submitStep($case, $number, $data, $request->file('files', []), $request->user());

        return response()->json([
            'message' => 'Etapa enviada para análise do assessor.',
            ...$presenter->full($case->fresh()),
        ]);
    }

    /**
     * Cliente salva o que já preencheu (rascunho), sem enviar para análise.
     * A etapa continua aberta para edição e o assessor não é avisado.
     */
    public function save(
        Request $request,
        ImmigrationCase $case,
        int $number,
        ProcessCatalog $catalog,
        CaseWorkflow $workflow,
        CasePresenter $presenter,
    ): JsonResponse {
        $data = $this->stepInput($request, $case, $number, $catalog);

        $workflow->saveStepDraft($case, $number, $data, $request->file('files', []), $request->user());

        return response()->json([
            'message' => 'Alterações salvas.',
            ...$presenter->full($case->fresh()),
        ]);
    }

    /** Confere dono e etapa e valida o formato dos campos e arquivos (nada é obrigatório). */
    private function stepInput(Request $request, ImmigrationCase $case, int $number, ProcessCatalog $catalog): array
    {
        abort_unless($case->user_id === $request->user()->id, 403, 'Este processo não pertence a você.');

        $step = $catalog->step($case->visa_type, $number);
        abort_if($step === null, 404, 'Etapa inexistente.');

        $rules = [];
        foreach ($catalog->fieldRules($step, requireFilled: false) as $key => $fieldRules) {
            $rules["data.{$key}"] = $fieldRules;
        }
        $rules = array_merge($rules, $catalog->documentRules($step));
        $rules['data'] = ['nullable', 'array'];

        return $request->validate($rules)['data'] ?? [];
    }

    /** Agente aprova ou recusa a etapa enviada. */
    public function review(
        Request $request,
        ImmigrationCase $case,
        int $number,
        CaseWorkflow $workflow,
        CasePresenter $presenter,
    ): JsonResponse {
        abort_unless($case->agent_id === $request->user()->id, 403, 'Você não é o assessor responsável por este processo.');

        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'reason' => ['required_if:decision,reject', 'nullable', 'string', 'min:10', 'max:2000'],
            // versão do envio que o assessor estava vendo (submitted_at); se o cliente atualizou depois, recusa
            'version' => ['nullable', 'string'],
        ]);

        if (! empty($data['version'])) {
            $current = $case->steps()->where('number', $number)->value('submitted_at');
            $currentIso = $current ? \Illuminate\Support\Carbon::parse($current)->toIso8601String() : null;
            if ($currentIso && \Illuminate\Support\Carbon::parse($data['version'])->notEqualTo(\Illuminate\Support\Carbon::parse($currentIso))) {
                return response()->json([
                    'message' => 'O cliente atualizou este envio enquanto você revisava. Confira as alterações antes de decidir.',
                    'code' => 'step_updated',
                    ...$presenter->full($case->fresh()),
                ], 409);
            }
        }

        $reviewed = $workflow->reviewStep(
            $case,
            $number,
            $data['decision'] === 'approve',
            $data['reason'] ?? null,
            $request->user(),
        );

        return response()->json([
            'message' => match (true) {
                $reviewed->status === CaseStep::PARTIAL => 'Envio aprovado. A etapa continua aberta até o cliente enviar o que falta.',
                $data['decision'] === 'approve' => 'Etapa aprovada.',
                default => 'Etapa recusada. O cliente foi notificado.',
            },
            ...$presenter->full($case->fresh()),
        ]);
    }

    /**
     * IA: lê um documento (PDF/JPG/PNG) e devolve os valores dos campos da etapa
     * para pré-preencher o formulário. Não grava nada: o cliente confere e envia.
     */
    public function autofill(Request $request, ImmigrationCase $case, int $number, ProcessCatalog $catalog, DocumentAutofill $autofill): JsonResponse
    {
        abort_unless($case->user_id === $request->user()->id, 403, 'Este processo não pertence a você.');

        $step = $catalog->stepForCase($case, $number);
        abort_if($step === null, 404, 'Etapa inexistente.');
        abort_unless(
            in_array($step['key'] ?? null, config('visaone.document_ai.steps', []), true),
            422,
            'Esta etapa não tem preenchimento automático.',
        );

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        try {
            $fields = $autofill->extract($step, $request->file('file'));
        } catch (DocumentAutofillException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getCode() ?: 422);
        }

        return response()->json([
            'fields' => (object) $fields,
            'filled' => count($fields),
            'message' => count($fields)
                ? 'Campos preenchidos a partir do documento. Confira antes de enviar.'
                : 'Não encontramos dados deste formulário no documento.',
        ]);
    }
}
