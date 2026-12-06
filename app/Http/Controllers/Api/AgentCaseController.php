<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ImmigrationCase;
use App\Services\CasePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentCaseController extends Controller
{
    /** Casos aceitos pelo agente logado. */
    public function index(Request $request, CasePresenter $presenter): JsonResponse
    {
        $cases = ImmigrationCase::query()
            ->with('agent.agentProfile')
            ->where('agent_id', $request->user()->id)
            ->latest('accepted_at')
            ->get()
            ->map(fn (ImmigrationCase $case) => $presenter->summary($case));

        return response()->json(['items' => $cases]);
    }

    /** Arquiva o caso (só some da lista de ativos; nada é apagado). */
    public function archive(Request $request, ImmigrationCase $case, CasePresenter $presenter): JsonResponse
    {
        return $this->setArchived($request, $case, $presenter, true);
    }

    /** Tira o caso do arquivo. */
    public function unarchive(Request $request, ImmigrationCase $case, CasePresenter $presenter): JsonResponse
    {
        return $this->setArchived($request, $case, $presenter, false);
    }

    private function setArchived(Request $request, ImmigrationCase $case, CasePresenter $presenter, bool $archived): JsonResponse
    {
        abort_unless($case->agent_id === $request->user()->id, 403, 'Este caso não é seu.');

        $case->update(['archived_at' => $archived ? now() : null]);

        return response()->json([
            'message' => $archived ? 'Caso arquivado.' : 'Caso desarquivado.',
            'case' => $presenter->summary($case->fresh()),
        ]);
    }
}
