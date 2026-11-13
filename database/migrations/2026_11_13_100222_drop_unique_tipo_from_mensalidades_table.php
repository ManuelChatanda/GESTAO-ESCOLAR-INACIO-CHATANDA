<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mensalidades', function (Blueprint $table) {
            // Remove a constraint única que impedia múltiplas emissões no mesmo mês
            $table->dropUnique('mensalidade_tipo_unique');

            // Adiciona um índice NÃO-único para manter performance nas pesquisas
            $table->index(
                ['matricula_id', 'tipo', 'mes', 'ano'],
                'mensalidade_tipo_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('mensalidades', function (Blueprint $table) {
            $table->dropIndex('mensalidade_tipo_index');
            $table->unique(
                ['matricula_id', 'tipo', 'mes', 'ano'],
                'mensalidade_tipo_unique'
            );
        });
    }
};