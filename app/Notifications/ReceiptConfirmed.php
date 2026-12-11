<?php

namespace App\Notifications;

use App\Models\ImmigrationCase;
use Illuminate\Notifications\Notification;

/** Aviso ao assessor: o cliente confirmou que recebeu o documento final e o processo foi concluído. */
class ReceiptConfirmed extends Notification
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
            'type' => 'case_received',
            'title' => 'Processo concluído',
            'message' => "{$this->case->first_name} confirmou que recebeu o documento final.",
            'case_uuid' => $this->case->uuid,
        ];
    }
}
