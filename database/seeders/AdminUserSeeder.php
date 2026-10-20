<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('admin123'),
                'perfil' => 'admin',
                'ativo' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'professor@escola.ao'],
            [
                'name' => 'Professor Teste',
                'password' => Hash::make('prof123'),
                'perfil' => 'professor',
                'ativo' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'secretaria@escola.ao'],
            [
                'name' => 'Secretaria Teste',
                'password' => Hash::make('sec123'),
                'perfil' => 'secretaria',
                'ativo' => true,
            ]
        );
    }
}
