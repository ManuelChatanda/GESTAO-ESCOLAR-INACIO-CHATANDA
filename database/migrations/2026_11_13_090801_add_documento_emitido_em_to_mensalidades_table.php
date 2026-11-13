<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mensalidades', function (Blueprint $table) {
            $table->timestamp('documento_emitido_em')
                ->nullable()
                ->after('estado')
                ->comment('Data em que o pagamento foi usado para emitir o documento. NULL = ainda não foi usado.');
        });
    }

    public function down(): void
    {
        Schema::table('mensalidades', function (Blueprint $table) {
            $table->dropColumn('documento_emitido_em');
        });
    }
};