<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alunos', function (Blueprint $table) {
            $table->id();
            $table->string('numero_matricula')->unique();
            $table->string('nome_completo');
            $table->date('data_nascimento');
            $table->enum('sexo', ['M', 'F']);
            $table->string('numero_bi')->unique();
            $table->string('morada')->nullable();
            $table->string('nome_encarregado');
            $table->string('contacto_encarregado');
            $table->string('email_encarregado')->nullable();
            $table->enum('estado', ['ativo', 'transferido', 'desistente', 'concluido'])->default('ativo');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alunos');
    }
};