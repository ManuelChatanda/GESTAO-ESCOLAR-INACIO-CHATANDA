<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE mensalidades MODIFY estado ENUM('pendente', 'pago', 'atrasado', 'isento', 'cancelada') NOT NULL DEFAULT 'pendente'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::table('mensalidades')->where('estado', 'cancelada')->update(['estado' => 'pendente']);

        DB::statement("ALTER TABLE mensalidades MODIFY estado ENUM('pendente', 'pago', 'atrasado', 'isento') NOT NULL DEFAULT 'pendente'");
    }
};