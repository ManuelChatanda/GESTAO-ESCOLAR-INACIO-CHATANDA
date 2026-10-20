// database/migrations/xxxx_add_tipo_operacao_to_matriculas_table.php

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matriculas', function (Blueprint $table) {
            $table->enum('tipo_operacao', [
                'matricula',      // aluno novo
                'confirmacao',    // aluno antigo
                'renovacao'       // renovação padrão
            ])->default('matricula')->after('estado');

            $table->boolean('primeira_matricula')
                  ->default(false)
                  ->after('tipo_operacao');

            $table->tinyInteger('mes_adiantado')
                  ->nullable()
                  ->after('primeira_matricula');

            $table->smallInteger('ano_adiantado')
                  ->nullable()
                  ->after('mes_adiantado');
        });
    }

    public function down(): void
    {
        Schema::table('matriculas', function (Blueprint $table) {
            $table->dropColumn([
                'tipo_operacao',
                'primeira_matricula',
                'mes_adiantado',
                'ano_adiantado'
            ]);
        });
    }
};