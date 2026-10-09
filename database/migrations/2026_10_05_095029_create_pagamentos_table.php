<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mensalidade_id')->constrained('mensalidades')->cascadeOnDelete();
            $table->decimal('valor_pago', 10, 2);
            $table->date('data_pagamento');
            $table->enum('metodo', ['dinheiro', 'transferencia', 'multicaixa', 'deposito']);
            $table->string('referencia')->nullable();
            $table->foreignId('registado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos');
    }
};