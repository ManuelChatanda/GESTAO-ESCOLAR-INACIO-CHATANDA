<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resultados_anuais', function (Blueprint $table) {
            $table->boolean('confirmado')->default(false)->after('observacao');
        });
    }

    public function down(): void
    {
        Schema::table('resultados_anuais', function (Blueprint $table) {
            $table->dropColumn('confirmado');
        });
    }
};
