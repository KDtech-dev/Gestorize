<?php

namespace Tests\Feature;

use App\Models\Funcionario;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedefinicaoSenhaTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organization;
    private User $gestor;
    private int $cpf = 10000000000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
        $this->organization = Organization::create(['name' => 'Loja A']);
        $this->gestor = $this->usuario('gestor');
    }

    public function test_senha_definida_pelo_gestor_obriga_o_funcionario_a_troca_la(): void
    {
        $funcionario = $this->usuario('funcionario');

        $this->actingAs($this->gestor, 'sanctum')
            ->putJson("/api/funcionarios/{$funcionario->id}", $this->novaSenha('senhaDoGestor1'))
            ->assertOk();

        $this->assertTrue($funcionario->fresh()->must_change_password);
    }

    public function test_editar_funcionario_sem_trocar_a_senha_nao_obriga_troca(): void
    {
        $funcionario = $this->usuario('funcionario');

        $this->actingAs($this->gestor, 'sanctum')
            ->putJson("/api/funcionarios/{$funcionario->id}", ['name' => 'Nome Novo'])
            ->assertOk();

        $this->assertFalse($funcionario->fresh()->must_change_password);
    }

    public function test_gestor_que_troca_a_propria_senha_em_funcionarios_nao_e_obrigado_a_troca_la(): void
    {
        $this->actingAs($this->gestor, 'sanctum')
            ->putJson("/api/funcionarios/{$this->gestor->id}", ['current_password' => '123456', ...$this->novaSenha('minhaSenhaNova1')])
            ->assertOk();

        $this->assertFalse($this->gestor->fresh()->must_change_password);
    }

    public function test_senha_definida_pelo_administrador_em_users_obriga_troca(): void
    {
        $funcionario = $this->usuario('funcionario');

        $this->actingAs($this->usuario('admin'), 'sanctum')
            ->putJson("/api/users/{$funcionario->id}", $this->novaSenha('senhaDoGestor1'))
            ->assertOk();

        $this->assertTrue($funcionario->fresh()->must_change_password);
    }

    public function test_troca_da_propria_senha_no_perfil_nao_obriga_troca(): void
    {
        $this->actingAs($this->gestor, 'sanctum')
            ->putJson('/api/me', [
                'name' => $this->gestor->name,
                'email' => $this->gestor->email,
                'current_password' => '123456',
                'password' => 'minhaSenhaNova1',
            ])
            ->assertOk();

        $this->assertFalse($this->gestor->fresh()->must_change_password);
    }

    public function test_funcionario_com_senha_redefinida_so_volta_a_usar_o_sistema_depois_de_troca_la(): void
    {
        $funcionario = $this->usuario('funcionario');
        $this->actingAs($this->gestor, 'sanctum')
            ->putJson("/api/funcionarios/{$funcionario->id}", $this->novaSenha('senhaDoGestor1'))
            ->assertOk();

        $this->actingAs($funcionario->fresh(), 'sanctum');
        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.must_change_password', true);
        $this->getJson('/api/clientes')->assertForbidden();

        $this->postJson('/api/primeiro-acesso/alterar-senha', [
            'current_password' => 'senhaDoGestor1',
            'password' => 'senhaSoMinha1',
            'password_confirmation' => 'senhaSoMinha1',
        ])->assertOk();

        $this->actingAs($funcionario->fresh(), 'sanctum');
        $this->getJson('/api/clientes')->assertOk();
    }

    private function usuario(string $papel): User
    {
        $usuario = User::factory()->create(['organization_id' => $this->organization->id]);
        $usuario->syncRoles([$papel]);
        Funcionario::create([
            'id' => $usuario->id,
            'organization_id' => $this->organization->id,
            'data_nascimento' => '1990-01-01',
            'cpf' => (string) $this->cpf++,
        ]);

        return $usuario;
    }

    private function novaSenha(string $senha): array
    {
        return ['password' => $senha, 'password_confirmation' => $senha];
    }
}
