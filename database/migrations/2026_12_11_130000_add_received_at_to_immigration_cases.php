<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data em que o cliente confirmou que recebeu o documento final em mãos.
 * O processo só fica "concluído" depois dessa confirmação.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('immigration_cases', function (Blueprint $table) {
            $table->date('received_at')->nullable()->after('completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('immigration_cases', function (Blueprint $table) {
            $table->dropColumn('received_at');
        });
    }
};
