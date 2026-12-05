<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * O cargo padrão dos agentes passa de "Agente de imigração" para "Assessor de imigração".
 * Atualiza também quem ainda tinha o cargo antigo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_profiles', function (Blueprint $table) {
            $table->string('job_title')->default('Assessor de imigração')->change();
        });

        DB::table('agent_profiles')
            ->where('job_title', 'Agente de imigração')
            ->update(['job_title' => 'Assessor de imigração']);
    }

    public function down(): void
    {
        Schema::table('agent_profiles', function (Blueprint $table) {
            $table->string('job_title')->default('Agente de imigração')->change();
        });

        DB::table('agent_profiles')
            ->where('job_title', 'Assessor de imigração')
            ->update(['job_title' => 'Agente de imigração']);
    }
};
