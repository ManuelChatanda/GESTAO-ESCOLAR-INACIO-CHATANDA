<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fechos_caixa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('data');
            $table->unsignedInteger('sequencia');
            $table->json('totais_sistema');
            $table->decimal('dinheiro_esperado', 12, 2);
            $table->decimal('dinheiro_contado', 12, 2);
            $table->decimal('diferenca', 12, 2);
            $table->text('observacao')->nullable();
            $table->dateTime('fechado_em');
            $table->dateTime('reaberto_em')->nullable();
            $table->foreignId('reaberto_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motivo_reabertura')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'data', 'sequencia']);
            $table->index(['data', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fechos_caixa');
    }
};
