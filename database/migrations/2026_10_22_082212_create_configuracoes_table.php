<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracoes', function (Blueprint $table) {
            $table->id();
            $table->string('nome_escola')->default('Tandasoft Gestão Escolar');
            $table->string('nif')->nullable();
            $table->string('logo')->nullable();
            $table->date('data_expiracao')->nullable(); // Data limite do sistema
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracoes');
    }
};