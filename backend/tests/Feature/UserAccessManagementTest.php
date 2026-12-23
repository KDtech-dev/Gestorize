<?php

namespace Tests\Feature;

use App\Models\Funcionario;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAccessManagementTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organization;
    private User $operador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
        $this->organization = Organization::create(['name' => 'Loja A']);
        $this->operador = User::factory()->create(['organization_id' => $this->organization->id]);
        $this->operador->syncRoles(['funcionario']);
        $this->operador->givePermissionTo(['users.ver', 'users.criar', 'users.editar']);
        Funcionario::create(['id' => $this->operador->id, 'organization_id' => $this->organization->id, 'cpf' => '52998224725']);
    }

    private function novoUsuario(array $extra = []): array
    {
        return [
            'name' => 'Pessoa Nova',
            'email' => 'pessoa.nova@example.com',
            'password' => 'senha-segura-123',
            'password_confirmation' => 'senha-segura-123',
            'role' => 'funcionario',
            'endereco' => [
                'cep' => '01310-100',
                'logradouro' => 'Av. Paulista',
                'numero' => '1000',
                'bairro' => 'Bela Vista',
                'cidade' => 'São Paulo',
                'estado' => 'SP',
            ],
            ...$extra,
        ];
    }

    public function test_sem_gerenciar_acessos_nao_altera_as_proprias_permissoes(): void
    {
        $this->actingAs($this->operador, 'sanctum');

        $this->putJson("/api/users/{$this->operador->id}", ['permissions' => ['acessos.gerenciar']])
            ->assertForbidden();

        $this->assertFalse($this->operador->fresh()->hasPermissionTo('acessos.gerenciar'));
    }

    public function test_sem_gerenciar_acessos_nao_se_promove_a_gestor(): void
    {
        $this->actingAs($this->operador, 'sanctum');

        $this->putJson("/api/users/{$this->operador->id}", ['role' => 'gestor'])->assertForbidden();

        $this->assertFalse($this->operador->fresh()->hasRole('gestor'));
    }

    public function test_sem_gerenciar_acessos_ainda_edita_o_proprio_nome(): void
    {
        $this->actingAs($this->operador, 'sanctum');

        $this->putJson("/api/users/{$this->operador->id}", ['name' => 'Nome Atualizado'])->assertOk();

        $this->assertSame('Nome Atualizado', $this->operador->fresh()->name);
    }

    public function test_sem_gerenciar_acessos_nao_cria_usuario_com_permissoes(): void
    {
        $this->actingAs($this->operador, 'sanctum');

        $this->postJson('/api/users', $this->novoUsuario(['permissions' => ['acessos.gerenciar']]))
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'pessoa.nova@example.com']);
    }

    public function test_sem_gerenciar_acessos_nao_cria_gestor(): void
    {
        $this->actingAs($this->operador, 'sanctum');

        $this->postJson('/api/users', $this->novoUsuario(['role' => 'gestor']))->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'pessoa.nova@example.com']);
    }

    public function test_com_gerenciar_acessos_so_concede_o_que_possui(): void
    {
        $this->operador->givePermissionTo('acessos.gerenciar');
        $this->actingAs($this->operador, 'sanctum');

        $this->putJson("/api/users/{$this->operador->id}", ['permissions' => ['users.ver', 'acessos.gerenciar', 'clientes.excluir']])
            ->assertForbidden();

        $this->assertFalse($this->operador->fresh()->hasPermissionTo('clientes.excluir'));
    }
}
