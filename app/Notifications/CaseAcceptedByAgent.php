<?php

namespace App\Notifications;

use App\Models\ImmigrationCase;
use Illuminate\Notifications\Notification;

/**
 * Aviso no sininho. Sem fila: só grava no banco, então chega na hora
 * (não depende de um "queue worker" rodando).
 */
class CaseAcceptedByAgent extends Notification
{
    public function __construct(public ImmigrationCase $case)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'case_accepted',
            'title' => 'Um assessor aceitou seu caso',
            'message' => 'Seu assessor já está responsável pelo processo. Confira o perfil dele no painel.',
            'case_uuid' => $this->case->uuid,
        ];
    }
}
