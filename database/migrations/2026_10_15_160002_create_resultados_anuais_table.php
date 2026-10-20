<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resultados_anuais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('resultado', ['pendente', 'transita', 'repete', 'conclui'])->default('pendente');
            $table->foreignId('classe_seguinte_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('observacao', 500)->nullable();
            $table->foreignId('decidido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decidido_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resultados_anuais');
    }
};