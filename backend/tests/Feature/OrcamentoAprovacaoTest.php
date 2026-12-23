<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Orcamento;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrcamentoAprovacaoTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organization;
    private Orcamento $orcamento;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
        $this->organization = Organization::create(['name' => 'Loja A']);
        $cliente = Cliente::create(['nome' => 'Cliente Teste', 'tipo' => 'pf']);
        $this->orcamento = Orcamento::create([
            'titulo' => 'Orçamento de teste',
            'cliente_id' => $cliente->id,
            'data_orcamento' => now()->toDateString(),
        ]);
    }

    private function usuario(?string $papel, array $permissoes = []): User
    {
        $user = User::factory()->create(['organization_id' => $this->organization->id]);
        if ($papel) {
            $user->syncRoles([$papel]);
        }
        if ($permissoes) {
            $user->givePermissionTo($permissoes);
        }

        return $user;
    }

    public function test_funcionario_que_cria_orcamentos_nao_aprova(): void
    {
        $this->actingAs($this->usuario('funcionario'), 'sanctum');

        $this->patchJson("/api/orcamentos/{$this->orcamento->id}/aprovar")->assertForbidden();

        $this->assertSame('pendente', $this->orcamento->fresh()->status);
    }

    public function test_gestor_aprova_orcamento(): void
    {
        $gestor = $this->usuario('gestor');
        $this->actingAs($gestor, 'sanctum');

        $this->patchJson("/api/orcamentos/{$this->orcamento->id}/aprovar")->assertOk();

        $this->assertSame('aprovado', $this->orcamento->fresh()->status);
        $this->assertSame($gestor->id, $this->orcamento->fresh()->aprovado_por);
    }

    public function test_usuario_apenas_com_permissao_de_aprovar_aprova(): void
    {
        $this->actingAs($this->usuario(null, ['orcamentos.ver', 'orcamentos.aprovar']), 'sanctum');

        $this->patchJson("/api/orcamentos/{$this->orcamento->id}/aprovar")->assertOk();

        $this->assertSame('aprovado', $this->orcamento->fresh()->status);
    }

    public function test_migration_concede_aprovacao_ao_gestor_em_banco_existente(): void
    {
        $gestor = Role::findByName('gestor', 'api');
        $gestor->revokePermissionTo('orcamentos.aprovar');
        $this->assertFalse($gestor->fresh()->hasPermissionTo('orcamentos.aprovar'));

        $migration = require database_path('migrations/2026_12_22_000001_grant_quote_approval_to_managers.php');
        $migration->up();

        $this->assertTrue(Role::findByName('gestor', 'api')->hasPermissionTo('orcamentos.aprovar'));
        $this->assertFalse(Role::findByName('funcionario', 'api')->hasPermissionTo('orcamentos.aprovar'));
    }
}
