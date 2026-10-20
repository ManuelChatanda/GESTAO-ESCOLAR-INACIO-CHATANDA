// database/migrations/xxxx_add_recibo_to_pagamentos_table.php

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagamentos', function (Blueprint $table) {
            $table->string('numero_recibo', 30)
                  ->nullable()
                  ->unique()
                  ->after('referencia');

            $table->string('hash_recibo', 64)
                  ->nullable()
                  ->after('numero_recibo');

            $table->text('observacoes')
                  ->nullable()
                  ->after('hash_recibo');
        });
    }

    public function down(): void
    {
        Schema::table('pagamentos', function (Blueprint $table) {
            $table->dropColumn(['numero_recibo', 'hash_recibo', 'observacoes']);
        });
    }
};