<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CaseAssignment;
use App\Services\CasePresenter;
use App\Services\CaseWorkflow;
use App\Services\ProcessCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentOfferController extends Controller
{
    /** Lista de casos recebidos (aguardando aceite do agente). */
    public function index(Request $request, ProcessCatalog $catalog): JsonResponse
    {
        $offers = CaseAssignment::query()
            ->with('immigrationCase')
            ->where('agent_id', $request->user()->id)
            ->where('status', CaseAssignment::OFFERED)
            ->latest('offered_at')
            ->get()
            ->map(fn (CaseAssignment $a) => [
                'id' => $a->id,
                'offered_at' => $a->offered_at->toIso8601String(),
                'case' => [
                    'first_name' => $a->immigrationCase->first_name,
                    'last_name' => $a->immigrationCase->last_name,
                    'visa_type' => $a->immigrationCase->visa_type,
                    'visa_label' => config("processes.visa_types.{$a->immigrationCase->visa_type}.label"),
                    'origin_country' => $a->immigrationCase->origin_country,
                    'destination_country' => $a->immigrationCase->destination_country,
                    'total_steps' => $catalog->stepCount($a->immigrationCase->visa_type),
                ],
            ]);

        return response()->json(['items' => $offers]);
    }

    /**
     * Pré-visualização do caso antes de aceitar: resumo e etapas (dados e nomes dos
     * documentos), sem mensagens e sem download de arquivos. Só para o assessor que
     * recebeu a oferta e só enquanto ela estiver pendente.
     */
    public function show(Request $request, CaseAssignment $assignment, CasePresenter $presenter): JsonResponse
    {
        abort_unless($assignment->agent_id === $request->user()->id, 403);
        abort_unless($assignment->status === CaseAssignment::OFFERED, 422, 'Esta oferta não está mais disponível.');

        $case = $assignment->immigrationCase;

        // só a primeira etapa (dados pessoais): as próximas dependem da aprovação do assessor
        $steps = collect($presenter->steps($case))->take(1)->map(function (array $step) {
            // sem links de download: os arquivos só ficam acessíveis depois de aceitar
            $step['documents'] = collect($step['documents'])->map(function (array $doc) {
                $doc['uploaded'] = collect($doc['uploaded'])->map(fn ($f) => ['id' => $f['id'], 'name' => $f['name'], 'size' => $f['size']])->all();

                return $doc;
            })->all();

            return $step;
        })->all();

        return response()->json([
            'offer' => ['id' => $assignment->id, 'offered_at' => $assignment->offered_at->toIso8601String()],
            'case' => $presenter->summary($case),
            'steps' => $steps,
        ]);
    }

    public function accept(Request $request, CaseAssignment $assignment, CaseWorkflow $workflow): JsonResponse
    {
        abort_unless($assignment->agent_id === $request->user()->id, 403);
        abort_unless($assignment->status === CaseAssignment::OFFERED, 422, 'Esta oferta não está mais disponível.');

        $case = $workflow->acceptOffer($assignment);

        return response()->json([
            'message' => 'Caso aceito. Agora você pode analisar as etapas.',
            'case_uuid' => $case->uuid,
        ]);
    }

    public function decline(Request $request, CaseAssignment $assignment, CaseWorkflow $workflow): JsonResponse
    {
        abort_unless($assignment->agent_id === $request->user()->id, 403);
        abort_unless($assignment->status === CaseAssignment::OFFERED, 422, 'Esta oferta não está mais disponível.');

        $next = $workflow->declineOffer($assignment);

        return response()->json([
            'message' => $next
                ? 'Caso recusado. Ele foi encaminhado a outro assessor.'
                : 'Caso recusado. Não há mais assessores disponíveis no momento.',
        ]);
    }
}
