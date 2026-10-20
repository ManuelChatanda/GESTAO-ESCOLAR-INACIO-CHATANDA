// database/migrations/xxxx_add_tipo_aluno_to_alunos_table.php

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->enum('tipo_aluno', [
                'novo',           // 1ª matrícula
                'antigo',         // já estudou na escola
                'transferido',    // veio de outra escola
                'concluinte'      // terminou ciclo
            ])->default('novo')->after('sexo');

            $table->foreignId('ano_primeira_matricula_id')
                  ->nullable()
                  ->after('tipo_aluno')
                  ->constrained('ano_lectivos')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->dropForeign(['ano_primeira_matricula_id']);
            $table->dropColumn(['tipo_aluno', 'ano_primeira_matricula_id']);
        });
    }
};