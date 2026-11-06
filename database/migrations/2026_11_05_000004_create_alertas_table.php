<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('chave', 120);
            $table->string('categoria', 30);
            $table->string('titulo', 180);
            $table->string('mensagem', 500);
            $table->string('referencia_tipo', 60)->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->timestamp('lida_em')->nullable();
            $table->timestamp('resolvido_em')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'chave']);
            $table->index(['user_id', 'resolvido_em', 'lida_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas');
    }
};
