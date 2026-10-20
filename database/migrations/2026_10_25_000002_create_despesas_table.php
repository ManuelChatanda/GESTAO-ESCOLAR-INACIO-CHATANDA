<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('despesas', function (Blueprint $table) {
            $table->id();
            $table->string('categoria', 40);
            $table->string('descricao');
            $table->decimal('valor', 12, 2);
            $table->date('data_despesa');
            $table->enum('metodo', ['dinheiro', 'transferencia', 'multicaixa', 'deposito']);
            $table->string('referencia')->nullable();
            $table->foreignId('registado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['data_despesa', 'categoria']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('despesas');
    }
};
