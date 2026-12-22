<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modelos_documento', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('tipo', 40)->index();
            $table->string('formato', 10); // imagem | texto
            $table->decimal('largura_mm', 6, 2);
            $table->decimal('altura_mm', 6, 2);
            $table->longText('definicao');
            $table->boolean('activo')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modelos_documento');
    }
};
