<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->criar('admin@gmail.com', 'Administrador', 'admin', env('ADMIN_PASSWORD'));

        // Contas de demonstração: nunca numa instalação real.
        if (app()->environment('local', 'testing')) {
            $this->criar('professor@escola.ao', 'Professor Teste', 'professor', env('DEMO_PASSWORD'));
            $this->criar('secretaria@escola.ao', 'Secretaria Teste', 'secretaria', env('DEMO_PASSWORD'));
        }
    }

    private function criar(string $email, string $nome, string $perfil, ?string $senha): void
    {
        if (User::where('email', $email)->exists()) {
            return;
        }

        $gerada = blank($senha);
        $senha = $gerada ? Str::password(14, symbols: false) : $senha;

        User::create([
            'email' => $email,
            'name' => $nome,
            'password' => Hash::make($senha),
            'perfil' => $perfil,
            'ativo' => true,
        ]);

        if ($gerada) {
            $this->command?->warn("Senha gerada para {$email}: {$senha} (altere-a no primeiro acesso)");
        }
    }
}
