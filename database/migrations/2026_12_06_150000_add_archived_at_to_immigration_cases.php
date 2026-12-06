<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Assessor pode arquivar um caso (some da lista de ativos, sem apagar nada). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('immigration_cases', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('immigration_cases', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });
    }
};
