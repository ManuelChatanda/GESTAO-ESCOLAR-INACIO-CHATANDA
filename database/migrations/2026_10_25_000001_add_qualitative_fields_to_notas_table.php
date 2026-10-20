<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notas', function (Blueprint $table) {
            $table->string('mac_qualitativa', 16)->nullable()->after('media_final');
            $table->string('prova_professor_qualitativa', 16)->nullable()->after('mac_qualitativa');
            $table->string('prova_trimestral_qualitativa', 16)->nullable()->after('prova_professor_qualitativa');
            $table->string('classificacao_qualitativa', 16)->nullable()->after('prova_trimestral_qualitativa');
            $table->text('apreciacao_descritiva')->nullable()->after('classificacao_qualitativa');
        });
    }

    public function down(): void
    {
        Schema::table('notas', function (Blueprint $table) {
            $table->dropColumn([
                'mac_qualitativa',
                'prova_professor_qualitativa',
                'prova_trimestral_qualitativa',
                'classificacao_qualitativa',
                'apreciacao_descritiva',
            ]);
        });
    }
};
