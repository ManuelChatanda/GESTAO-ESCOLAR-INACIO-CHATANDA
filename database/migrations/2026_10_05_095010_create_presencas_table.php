<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presencas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('matriculas')->cascadeOnDelete();
            $table->foreignId('disciplina_id')->nullable()->constrained('disciplinas')->nullOnDelete();
            $table->date('data');
            $table->enum('estado', ['presente', 'falta', 'falta_justificada', 'atraso'])->default('presente');
            $table->foreignId('marcado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['matricula_id', 'disciplina_id', 'data'], 'presenca_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presencas');
    }
};