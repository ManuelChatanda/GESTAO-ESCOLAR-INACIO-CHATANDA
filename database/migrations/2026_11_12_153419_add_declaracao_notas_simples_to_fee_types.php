<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TAXA_TYPES = "'matricula_novo', 'matricula_transferido', 'inscricao', 'renovacao', 'propina', 'cartao_estudante', 'transporte', 'uniforme', 'declaracao_notas', 'declaracao_simples', 'historico'";

    private const MENSALIDADE_TYPES = "'propina', 'matricula_novo', 'matricula_transferido', 'inscricao', 'renovacao', 'certificado', 'multa', 'outro', 'cartao_estudante', 'transporte', 'uniforme', 'declaracao_notas', 'declaracao_simples', 'historico'";

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') return;

        // Remove 'declaracao' genérico se existir, e adiciona os dois específicos
        DB::table('mensalidades')
            ->where('tipo', 'declaracao')
            ->update(['tipo' => 'declaracao_simples']);

        DB::statement('ALTER TABLE valores_taxa_por_classe MODIFY tipo ENUM(' . self::TAXA_TYPES . ') NOT NULL');
        DB::statement('ALTER TABLE mensalidades MODIFY tipo ENUM(' . self::MENSALIDADE_TYPES . ") NOT NULL DEFAULT 'propina'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') return;

        DB::table('mensalidades')
            ->whereIn('tipo', ['declaracao_notas', 'declaracao_simples'])
            ->update(['tipo' => 'outro']);

        DB::table('valores_taxa_por_classe')
            ->whereIn('tipo', ['declaracao_notas', 'declaracao_simples'])
            ->delete();

        DB::statement("ALTER TABLE mensalidades MODIFY tipo ENUM('propina', 'matricula_novo', 'matricula_transferido', 'inscricao', 'renovacao', 'certificado', 'multa', 'outro', 'cartao_estudante', 'transporte', 'uniforme') NOT NULL DEFAULT 'propina'");
        DB::statement("ALTER TABLE valores_taxa_por_classe MODIFY tipo ENUM('matricula_novo', 'matricula_transferido', 'inscricao', 'renovacao', 'propina', 'cartao_estudante', 'transporte', 'uniforme') NOT NULL");
    }
};