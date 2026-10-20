<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pautas_fechamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('turma_id')->constrained()->cascadeOnDelete();
            $table->foreignId('disciplina_id')->constrained()->cascadeOnDelete();
            $table->string('periodo', 20);
            $table->boolean('bloqueado')->default(true);
            $table->foreignId('bloqueado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['turma_id', 'disciplina_id', 'periodo'], 'pauta_fechamento_unico');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pautas_fechamentos');
    }
};