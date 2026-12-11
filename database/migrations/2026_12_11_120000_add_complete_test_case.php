<?php

use Database\Seeders\CompleteTestCaseSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Adiciona o caso de teste completo (test.complete@n2p.com, assessora Hellyn).
 * Não apaga nada do que já existe; roda uma única vez e não repete se o cliente já existir.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new CompleteTestCaseSeeder)->run();
    }

    public function down(): void
    {
        // dados de teste: não são removidos automaticamente
    }
};
