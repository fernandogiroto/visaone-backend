<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Zera a base de usuários de novo (06/12/2026, 2ª vez): apaga todos os usuários e tudo ligado a eles
 * (processos, etapas, ofertas, mensagens, documentos, notificações, tokens, sessões).
 * Roda uma única vez em cada banco. Em seguida o AgentSeeder recria só a assessora
 * Hellyn Rosa. Não tem volta.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'case_documents', 'case_messages', 'case_assignments', 'case_steps',
            'immigration_cases', 'agent_profiles', 'notifications',
            'personal_access_tokens', 'password_reset_tokens', 'sessions', 'users',
        ] as $table) {
            DB::table($table)->delete();
        }

        // arquivos enviados nos processos
        File::deleteDirectory(storage_path('app/private/cases'));
    }

    public function down(): void
    {
        // dados apagados não voltam
    }
};
