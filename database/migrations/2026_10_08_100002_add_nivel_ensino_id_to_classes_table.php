<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->foreignId('nivel_ensino_id')
                  ->nullable()
                  ->after('ordem')
                  ->constrained('niveis_ensino')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropForeign(['nivel_ensino_id']);
            $table->dropColumn('nivel_ensino_id');
        });
    }
};