<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notas', function (Blueprint $table) {
            $table->decimal('recurso', 4, 2)->nullable()->after('exame');
        });

        Schema::table('configuracoes', function (Blueprint $table) {
            $table->string('governo_provincial')->default('Governo Provincial de Luanda')->after('endereco');
            // Desligadas por defeito: a escola decide quando as adopta.
            $table->boolean('regra_recurso')->default(false);
            $table->boolean('regra_transicao_condicional')->default(false);
            $table->boolean('regra_faltas')->default(false);
        });

        Schema::table('ano_lectivos', function (Blueprint $table) {
            $table->date('inicio_2_trimestre')->nullable()->after('data_inicio');
            $table->date('inicio_3_trimestre')->nullable()->after('inicio_2_trimestre');
        });
    }

    public function down(): void
    {
        Schema::table('notas', fn (Blueprint $table) => $table->dropColumn('recurso'));
        Schema::table('configuracoes', fn (Blueprint $table) => $table->dropColumn([
            'governo_provincial', 'regra_recurso', 'regra_transicao_condicional', 'regra_faltas',
        ]));
        Schema::table('ano_lectivos', fn (Blueprint $table) => $table->dropColumn([
            'inicio_2_trimestre', 'inicio_3_trimestre',
        ]));
    }
};
