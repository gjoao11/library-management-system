<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Username único no banco (E5 do plano de evolução). Até aqui só a validação
 * do cadastro (`unique:users` no CreateAccountRequest) impedia a repetição;
 * agora o próprio banco recusa. Os usernames repetidos que já existissem foram
 * renomeados pelo saneamento do E1, que precisa rodar antes desta migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
        });
    }
};
