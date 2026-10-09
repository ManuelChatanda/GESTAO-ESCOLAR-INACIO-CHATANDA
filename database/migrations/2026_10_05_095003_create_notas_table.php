<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('matriculas')->cascadeOnDelete();
            $table->foreignId('disciplina_id')->constrained('disciplinas')->cascadeOnDelete();
            $table->foreignId('ano_lectivo_id')->constrained('ano_lectivos')->cascadeOnDelete();
            $table->enum('periodo', ['1_trimestre', '2_trimestre', '3_trimestre']);
            $table->decimal('mac', 4, 2)->nullable();
            $table->decimal('prova_professor', 4, 2)->nullable();
            $table->decimal('prova_trimestral', 4, 2)->nullable();
            $table->decimal('exame', 4, 2)->nullable();
            $table->decimal('media_final', 4, 2)->nullable();
            $table->enum('situacao', ['aprovado', 'reprovado', 'recuperacao'])->nullable();
            $table->foreignId('lancado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('alterado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('bloqueado')->default(false);
            $table->timestamps();
            $table->unique(['matricula_id', 'disciplina_id', 'periodo'], 'nota_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notas');
    }
};