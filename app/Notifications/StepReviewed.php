<?php

namespace App\Notifications;

use App\Models\ImmigrationCase;
use Illuminate\Notifications\Notification;

/**
 * Aviso no sininho. Sem fila: só grava no banco, então chega na hora
 * (não depende de um "queue worker" rodando).
 */
class StepReviewed extends Notification
{
    public function __construct(
        public ImmigrationCase $case,
        public int $number,
        public string $stepTitle,
        public bool $approved,
        public ?string $reason = null,
        /** @var array<int,string> obrigatórios que ainda faltam (aprovação parcial) */
        public array $missing = [],
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        if ($this->approved && $this->missing !== []) {
            return [
                'type' => 'step_partial',
                'title' => "Etapa {$this->number} aprovada parcialmente",
                'message' => "Envie o que falta para liberar a próxima etapa: ".implode(', ', $this->missing).'.',
                'case_uuid' => $this->case->uuid,
                'step' => $this->number,
            ];
        }

        if ($this->approved) {
            return [
                'type' => 'step_approved',
                'title' => "Etapa {$this->number} aprovada",
                'message' => "A etapa \"{$this->stepTitle}\" foi aprovada.",
                'case_uuid' => $this->case->uuid,
                'step' => $this->number,
            ];
        }

        return [
            'type' => 'step_rejected',
            'title' => "Etapa {$this->number} precisa de correção",
            'message' => "A etapa \"{$this->stepTitle}\" foi recusada: {$this->reason}",
            'case_uuid' => $this->case->uuid,
            'step' => $this->number,
        ];
    }
}
