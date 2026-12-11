<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ImmigrationCase;
use App\Services\CasePresenter;
use App\Services\CaseWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * O cliente confirma que recebeu o documento final em mãos.
 * Só depois disso o processo fica "concluído". Opcionalmente ele anexa uma foto ou PDF do documento.
 */
class CaseReceiptController extends Controller
{
    public function store(Request $request, ImmigrationCase $case, CaseWorkflow $workflow, CasePresenter $presenter): JsonResponse
    {
        abort_unless($case->user_id === $request->user()->id, 403, 'Somente o cliente pode confirmar o recebimento.');
        abort_unless(
            $case->status === ImmigrationCase::STATUS_AWAITING_RECEIPT,
            422,
            'Este processo não está aguardando a confirmação de recebimento.',
        );

        $data = $request->validate([
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $workflow->confirmReceipt($case, $request->user(), $data['received_at'], $request->file('file'));

        return response()->json([
            'message' => 'Recebimento confirmado. Processo concluído!',
            ...$presenter->full($case->fresh()),
        ]);
    }
}
