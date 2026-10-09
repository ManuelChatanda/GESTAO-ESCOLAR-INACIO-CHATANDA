<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matriculas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->constrained('alunos')->cascadeOnDelete();
            $table->foreignId('turma_id')->constrained('turmas')->cascadeOnDelete();
            $table->foreignId('ano_lectivo_id')->constrained('ano_lectivos')->cascadeOnDelete();
            $table->date('data_matricula');
            $table->enum('estado', ['ativa', 'cancelada', 'transferida'])->default('ativa');
            $table->timestamps();
            $table->unique(['aluno_id', 'ano_lectivo_id'], 'aluno_ano_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matriculas');
    }
};