// database/migrations/xxxx_mark_existing_alunos_as_antigo.php

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Alunos com mais de 1 matrícula = antigos
        DB::table('alunos')
            ->whereIn('id', function ($q) {
                $q->select('aluno_id')
                  ->from('matriculas')
                  ->groupBy('aluno_id')
                  ->havingRaw('COUNT(*) > 1');
            })
            ->update(['tipo_aluno' => 'antigo']);
    }

    public function down(): void
    {
        DB::table('alunos')->update(['tipo_aluno' => 'novo']);
    }
};