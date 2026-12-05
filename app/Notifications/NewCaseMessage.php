<?php

namespace App\Notifications;

use App\Models\CaseMessage;
use App\Models\ImmigrationCase;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Aviso no sininho (e em toast no painel) quando a outra pessoa do caso escreve
 * uma mensagem ou responde a um pedido.
 *
 * Sem fila: só grava uma linha na tabela de notificações, então vai na hora
 * (não depende de um "queue worker" rodando).
 */
class NewCaseMessage extends Notification
{
    public function __construct(
        public ImmigrationCase $case,
        public CaseMessage $message,
        public string $authorName,
        public bool $isAnswer = false,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $title = $this->isAnswer
            ? "{$this->authorName} respondeu ao seu pedido"
            : "Nova mensagem de {$this->authorName}";

        $text = $this->isAnswer
            ? (string) ($this->message->meta['label'] ?? 'Pedido respondido')
            : Str::limit($this->message->body, 120);

        return [
            'type' => 'case_message',
            'title' => $title,
            'message' => $text,
            'case_uuid' => $this->case->uuid,
            'message_id' => $this->message->id,
        ];
    }
}
