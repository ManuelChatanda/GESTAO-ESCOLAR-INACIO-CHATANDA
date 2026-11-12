<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avaliacoes_continuas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('matriculas')->cascadeOnDelete();
            $table->foreignId('disciplina_id')->constrained('disciplinas')->cascadeOnDelete();
            $table->foreignId('ano_lectivo_id')->constrained('ano_lectivos')->cascadeOnDelete();
            $table->enum('periodo', ['1_trimestre', '2_trimestre', '3_trimestre']);
            $table->string('descricao', 150); // "Ficha nº 1", "Trabalho de grupo", etc.
            $table->enum('tipo', [
                'ficha',
                'trabalho_casa',
                'trabalho_grupo',
                'participacao',
                'oral',
                'pratico',
                'outro',
            ])->default('outro');
            $table->date('data_avaliacao');
            $table->decimal('nota', 4, 2);
            $table->unsignedTinyInteger('peso')->default(1); // permite pesos diferentes
            $table->text('observacao')->nullable();
            $table->foreignId('lancado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('bloqueado')->default(false);
            $table->timestamps();

            $table->index(['matricula_id', 'disciplina_id', 'periodo']);
            $table->index(['ano_lectivo_id', 'periodo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avaliacoes_continuas');
    }
};