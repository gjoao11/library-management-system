<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remove a tabela cms_user_apis (E6 do plano de evolução). Ela vem do legado
 * (2015_03_27_085526_create_user_main_apis_table) e nenhum código do sistema
 * lê ou grava nela. O down() recria a tabela com as mesmas colunas, vazia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('cms_user_apis');
    }

    public function down(): void
    {
        Schema::create('cms_user_apis', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id')->unique();
            $table->string('user_api_key');
            $table->string('created_at');
            $table->string('updated_at');
        });
    }
};
