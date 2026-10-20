// database/migrations/xxxx_create_valores_taxa_por_classe_table.php

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('valores_taxa_por_classe', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo', [
                'matricula_novo',
                'matricula_transferido',
                'inscricao',
                'renovacao',
                'propina'
            ]);
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('ano_lectivo_id')->nullable()->constrained('ano_lectivos')->nullOnDelete();
            $table->decimal('valor', 12, 2);
            $table->timestamps();

            $table->unique(
                ['tipo', 'classe_id', 'ano_lectivo_id'],
                'valor_taxa_unico'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('valores_taxa_por_classe');
    }
};