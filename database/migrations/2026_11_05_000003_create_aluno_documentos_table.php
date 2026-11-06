<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aluno_documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tipo', 40);
            $table->string('titulo', 150);
            $table->string('nome_original');
            $table->string('caminho');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('tamanho');
            $table->string('observacao', 500)->nullable();
            $table->timestamps();
            $table->index(['aluno_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aluno_documentos');
    }
};
