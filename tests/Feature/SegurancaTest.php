<?php

namespace Tests\Feature;

use App\Models\Configuracao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SegurancaTest extends TestCase
{
    use RefreshDatabase;

    public function test_so_o_admin_acede_as_configuracoes(): void
    {
        foreach (['professor', 'secretaria', 'direcao'] as $perfil) {
            $user = User::factory()->create(['perfil' => $perfil, 'ativo' => true]);
            $this->actingAs($user)->get(route('configuracoes.edit'))->assertForbidden();
            $this->put(route('configuracoes.update'), ['nome_escola' => 'X'])->assertForbidden();
        }

        $admin = User::factory()->create(['perfil' => 'admin', 'ativo' => true]);
        $this->actingAs($admin)->get(route('configuracoes.edit'))->assertOk()->assertSee('Regras de avaliação');
        $this->put(route('configuracoes.update'), ['nome_escola' => 'Escola', 'regra_recurso' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(
            ['recurso' => true, 'condicional' => false, 'faltas' => false],
            Configuracao::regrasDeAvaliacao()
        );
    }

    public function test_utilizador_inativo_nao_entra_e_perde_a_sessao(): void
    {
        $user = User::factory()->create(['perfil' => 'professor', 'ativo' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_renovacao_da_licenca_usa_as_credenciais_do_ambiente(): void
    {
        $pedido = ['email' => 'dono@exemplo.ao', 'codigo' => 'codigo-teste', 'nova_data' => now()->addMonth()->toDateString()];

        config(['licenca.email' => null, 'licenca.codigo' => null]);
        $this->post(route('renovar.store'), $pedido)->assertSessionHasErrors('codigo');
        $this->post(route('renovar.store'), ['email' => '', 'codigo' => ''])->assertSessionHasErrors('codigo');

        config(['licenca.email' => 'dono@exemplo.ao', 'licenca.codigo' => 'codigo-teste']);
        $this->post(route('renovar.store'), ['codigo' => 'errado'] + $pedido)->assertSessionHasErrors('codigo');
        $this->post(route('renovar.store'), $pedido)->assertRedirect(route('login'));
        $this->assertSame($pedido['nova_data'], Configuracao::first()->data_expiracao->toDateString());

        $this->post(route('renovar.store'), $pedido);
        $this->post(route('renovar.store'), $pedido)->assertStatus(429);
    }
}
