<?php

use App\Models\Disciplina;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disciplinas', function (Blueprint $table) {
            $table->boolean('tem_exame')->default(false)->after('curso_id');
        });

        $disciplinas = DB::table('disciplinas')
            ->join('classes', 'classes.id', '=', 'disciplinas.classe_id')
            ->get(['disciplinas.id', 'disciplinas.nome', 'classes.ordem']);

        foreach ($disciplinas as $disciplina) {
            // Quem já lançou notas de exame numa disciplina mantém o cálculo com exame.
            $temExame = Disciplina::exameNacionalPrevisto((int) $disciplina->ordem, $disciplina->nome)
                || (in_array((int) $disciplina->ordem, [6, 9, 12], true)
                    && DB::table('notas')
                        ->where('disciplina_id', $disciplina->id)
                        ->where('periodo', '3_trimestre')
                        ->whereNotNull('exame')
                        ->exists());

            if ($temExame) {
                DB::table('disciplinas')->where('id', $disciplina->id)->update(['tem_exame' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('disciplinas', function (Blueprint $table) {
            $table->dropColumn('tem_exame');
        });
    }
};
