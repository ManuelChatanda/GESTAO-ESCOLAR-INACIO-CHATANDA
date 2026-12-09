<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagamentos', function (Blueprint $table) {
            $table->string('tipo_movimento', 20)->default('recebimento')->after('valor_pago');
            $table->foreignId('estorno_de_id')->nullable()->after('tipo_movimento')
                ->constrained('pagamentos')->restrictOnDelete();
            $table->text('motivo_estorno')->nullable()->after('estorno_de_id');
            $table->dateTime('reconciliado_em')->nullable();
            $table->foreignId('reconciliado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('referencia_reconciliacao')->nullable();
            $table->text('observacao_reconciliacao')->nullable();
            $table->index(['tipo_movimento', 'data_pagamento']);
        });
    }

    public function down(): void
    {
        Schema::table('pagamentos', function (Blueprint $table) {
            $table->dropIndex(['tipo_movimento', 'data_pagamento']);
            $table->dropConstrainedForeignId('estorno_de_id');
            $table->dropConstrainedForeignId('reconciliado_por');
            $table->dropColumn([
                'tipo_movimento',
                'motivo_estorno',
                'reconciliado_em',
                'referencia_reconciliacao',
                'observacao_reconciliacao',
            ]);
        });
    }
};
