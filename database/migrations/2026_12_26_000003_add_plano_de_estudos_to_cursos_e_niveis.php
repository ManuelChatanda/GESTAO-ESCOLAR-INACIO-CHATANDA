<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['cursos', 'niveis_ensino'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->string('decreto_plano_estudos')->nullable();
                $table->string('nivel_qnq', 60)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['cursos', 'niveis_ensino'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropColumn(['decreto_plano_estudos', 'nivel_qnq']);
            });
        }
    }
};
