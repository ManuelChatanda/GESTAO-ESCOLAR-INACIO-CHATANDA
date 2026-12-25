<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documentos_emitidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->nullable()->constrained('matriculas')->nullOnDelete();
            $table->string('tipo', 40);
            $table->unsignedInteger('numero')->nullable();
            $table->unsignedSmallInteger('ano');
            $table->string('codigo', 12)->unique();
            $table->string('codigo_nacional', 300)->nullable();
            $table->json('dados'); // o que o documento dizia no dia em que foi emitido
            $table->foreignId('emitido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tipo', 'ano', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_emitidos');
    }
};
