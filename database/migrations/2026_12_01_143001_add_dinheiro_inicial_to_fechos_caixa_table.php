<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fechos_caixa', function (Blueprint $table) {
            $table->decimal('dinheiro_inicial', 12, 2)->default(0)->after('totais_sistema');
        });
    }

    public function down(): void
    {
        Schema::table('fechos_caixa', function (Blueprint $table) {
            $table->dropColumn('dinheiro_inicial');
        });
    }
};
