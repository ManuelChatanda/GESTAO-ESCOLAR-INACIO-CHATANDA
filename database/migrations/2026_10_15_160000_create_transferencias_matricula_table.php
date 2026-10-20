<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transferencias_matricula', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained()->cascadeOnDelete();
            $table->foreignId('turma_origem_id')->constrained('turmas')->restrictOnDelete();
            $table->foreignId('turma_destino_id')->constrained('turmas')->restrictOnDelete();
            $table->date('data_transferencia');
            $table->string('motivo')->nullable();
            $table->foreignId('registado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transferencias_matricula');
    }
};