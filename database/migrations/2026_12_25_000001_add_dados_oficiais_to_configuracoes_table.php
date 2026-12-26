<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracoes', function (Blueprint $table) {
            // Saem no cabeçalho e nas assinaturas dos documentos oficiais.
            $table->string('decreto_criacao')->nullable()->after('governo_provincial');
            $table->string('nome_director')->nullable()->after('decreto_criacao');
            $table->string('nome_subdirector')->nullable()->after('nome_director');
        });
    }

    public function down(): void
    {
        Schema::table('configuracoes', fn (Blueprint $table) => $table->dropColumn(['decreto_criacao', 'nome_director', 'nome_subdirector']));
    }
};
