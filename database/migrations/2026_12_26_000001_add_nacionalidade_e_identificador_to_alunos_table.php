<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->string('nacionalidade', 60)->nullable()->after('provincia');
            $table->string('identificador_unico', 40)->nullable()->unique()->after('numero_matricula');
        });
    }

    public function down(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->dropUnique(['identificador_unico']);
            $table->dropColumn(['nacionalidade', 'identificador_unico']);
        });
    }
};
