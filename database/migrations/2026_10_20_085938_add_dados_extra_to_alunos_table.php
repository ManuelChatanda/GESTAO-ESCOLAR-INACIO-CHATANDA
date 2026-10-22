<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            // Adicionar novos campos
            $table->string('nome_pai')->nullable()->after('sexo');
            $table->string('nome_mae')->nullable()->after('nome_pai');
            $table->string('naturalidade')->nullable()->after('numero_bi');
            $table->string('provincia')->nullable()->after('naturalidade');
            $table->date('data_emissao_bi')->nullable()->after('provincia');
            $table->date('data_validade_bi')->nullable()->after('data_emissao_bi');

            // Tornar os campos do encarregado opcionais na base de dados (para não dar erro)
            $table->string('nome_encarregado')->nullable()->change();
            $table->string('contacto_encarregado')->nullable()->change();
            $table->string('email_encarregado')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->dropColumn([
                'nome_pai', 'nome_mae', 'naturalidade', 
                'provincia', 'data_emissao_bi', 'data_validade_bi'
            ]);
        });
    }
};<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            // Adicionar novos campos
            $table->string('nome_pai')->nullable()->after('sexo');
            $table->string('nome_mae')->nullable()->after('nome_pai');
            $table->string('naturalidade')->nullable()->after('numero_bi');
            $table->string('provincia')->nullable()->after('naturalidade');
            $table->date('data_emissao_bi')->nullable()->after('provincia');
            $table->date('data_validade_bi')->nullable()->after('data_emissao_bi');

            // Tornar os campos do encarregado opcionais na base de dados (para não dar erro)
            $table->string('nome_encarregado')->nullable()->change();
            $table->string('contacto_encarregado')->nullable()->change();
            $table->string('email_encarregado')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->dropColumn([
                'nome_pai', 'nome_mae', 'naturalidade', 
                'provincia', 'data_emissao_bi', 'data_validade_bi'
            ]);
        });
    }
};