<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notas_recurso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('matriculas')->cascadeOnDelete();
            $table->foreignId('disciplina_id')->constrained('disciplinas')->cascadeOnDelete();
            $table->decimal('nota', 4, 2);
            $table->foreignId('lancado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['matricula_id', 'disciplina_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notas_recurso');
    }
};
