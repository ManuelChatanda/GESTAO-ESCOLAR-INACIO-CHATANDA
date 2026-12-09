<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlunoIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_aluno_link_opens_the_student_list(): void
    {
        $user = User::factory()->create([
            'perfil' => 'admin',
            'ativo' => true,
        ]);

        $this->actingAs($user)
            ->get(route('alunos.index'))
            ->assertOk()
            ->assertSee('Lista de alunos')
            ->assertSee('Nenhum aluno encontrado.');
    }
}
