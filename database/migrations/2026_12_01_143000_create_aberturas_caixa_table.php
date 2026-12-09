<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aberturas_caixa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('data');
            $table->decimal('dinheiro_inicial', 12, 2);
            $table->text('observacao')->nullable();
            $table->dateTime('aberta_em');
            $table->timestamps();

            $table->unique(['user_id', 'data']);
            $table->index(['data', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aberturas_caixa');
    }
};
