<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disciplinas', function (Blueprint $table) {
            $table->foreignId('classe_id')
                  ->nullable()
                  ->after('codigo')
                  ->constrained('classes')
                  ->nullOnDelete();

            $table->foreignId('curso_id')
                  ->nullable()
                  ->after('classe_id')
                  ->constrained('cursos')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('disciplinas', function (Blueprint $table) {
            $table->dropForeign(['classe_id']);
            $table->dropForeign(['curso_id']);
            $table->dropColumn(['classe_id', 'curso_id']);
        });
    }
};