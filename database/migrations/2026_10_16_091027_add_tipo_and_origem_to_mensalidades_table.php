<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mensalidades', function (Blueprint $table) {
            $table->enum('tipo', [
                'propina',
                'matricula_novo',
                'matricula_transferido',
                'inscricao',
                'renovacao',
                'certificado',
                'multa',
                'outro',
            ])->default('propina')->after('ano');

            $table->enum('origem', [
                'matricula',
                'confirmacao',
                'financeiro',
                'manual',
            ])->default('financeiro')->after('tipo');

            $table->boolean('is_adiantamento')
                  ->default(false)
                  ->after('origem');

            $table->string('descricao', 255)
                  ->nullable()
                  ->after('is_adiantamento');
        });

        // Primeiro criar um índice normal para a FK ter onde se apoiar
        Schema::table('mensalidades', function (Blueprint $table) {
            $table->index('matricula_id', 'mensalidades_matricula_id_index_temp');
        });

        // Agora pode eliminar o índice único antigo e criar o novo
        Schema::table('mensalidades', function (Blueprint $table) {
            $table->dropUnique('mensalidade_unique');
            $table->unique(
                ['matricula_id', 'tipo', 'mes', 'ano'],
                'mensalidade_tipo_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('mensalidades', function (Blueprint $table) {
            $table->dropUnique('mensalidade_tipo_unique');
            $table->unique(['matricula_id', 'mes', 'ano'], 'mensalidade_unique');
            $table->dropColumn([
                'tipo',
                'origem',
                'is_adiantamento',
                'descricao',
            ]);
        });
    }
};