<?php

namespace App\Notifications;

use App\Models\ImmigrationCase;
use Illuminate\Notifications\Notification;

/**
 * Aviso no sininho. Sem fila: só grava no banco, então chega na hora
 * (não depende de um "queue worker" rodando).
 */
class CaseOfferedToAgent extends Notification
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
            'type' => 'case_offered',
            'title' => 'Novo caso disponível',
            'message' => "Caso de {$this->case->first_name} {$this->case->last_name} aguarda sua resposta.",
            'case_uuid' => $this->case->uuid,
        ];
    }
}
