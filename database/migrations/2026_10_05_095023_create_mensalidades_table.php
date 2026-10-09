<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mensalidades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('matriculas')->cascadeOnDelete();
            $table->tinyInteger('mes');
            $table->smallInteger('ano');
            $table->decimal('valor', 10, 2);
            $table->enum('estado', ['pendente', 'pago', 'atrasado', 'isento'])->default('pendente');
            $table->date('data_vencimento');
            $table->timestamps();
            $table->unique(['matricula_id', 'mes', 'ano'], 'mensalidade_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensalidades');
    }
};