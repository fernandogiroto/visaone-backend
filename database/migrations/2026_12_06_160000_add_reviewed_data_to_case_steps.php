<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cópia das respostas no momento da última revisão do assessor.
 * Serve para destacar, no próximo envio, o que o cliente mudou ou acrescentou.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('case_steps', function (Blueprint $table) {
            $table->json('reviewed_data')->nullable()->after('data');
        });
    }

    public function down(): void
    {
        Schema::table('case_steps', function (Blueprint $table) {
            $table->dropColumn('reviewed_data');
        });
    }
};
