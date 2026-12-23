<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Produto;
use App\Models\Role;
use App\Models\UnidadeMedida;
use App\Models\User;
use App\Models\Venda;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendaDescontoTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organization;
    private Produto $produto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesSeeder::class);
        $this->organization = Organization::create(['name' => 'Loja A']);
        $this->produto = Produto::create([
            'nome' => 'Produto de teste', 'preco_custo' => 10, 'porcentagem_lucro' => 20,
            'preco_venda' => 12, 'data_entrada' => now()->toDateString(),
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Geral'])->id,
            'unidade_medida_id' => UnidadeMedida::firstOrCreate(['sigla' => 'UN'], ['nome' => 'Unidade'])->id,
            'estoque' => 50, 'codigo_barras' => 'PRDDESCONTO1',
        ]);
    }

    private function entrarComo(string $papel): User
    {
        $user = User::factory()->create(['organization_id' => $this->organization->id]);
        $user->syncRoles([$papel]);
        $this->actingAs($user, 'sanctum');

        return $user;
    }

    private function vender(float $desconto)
    {
        return $this->postJson('/api/vendas', [
            'itens' => [['produto_id' => $this->produto->id, 'quantidade' => 2]],
            'forma_pagamento' => 'pix',
            'desconto' => $desconto,
        ]);
    }

    public function test_vendedor_sem_permissao_nao_aplica_desconto(): void
    {
        $this->entrarComo('funcionario');

        $this->vender(5)->assertUnprocessable()->assertJsonValidationErrors(['desconto']);

        $this->assertSame(0, Venda::count());
        $this->assertSame(50, (int) $this->produto->fresh()->estoque);
    }

    public function test_vendedor_sem_permissao_vende_sem_desconto(): void
    {
        $this->entrarComo('funcionario');

        $this->vender(0)->assertCreated();

        $this->assertEquals(24.0, (float) Venda::first()->valor_total);
    }

    public function test_gestor_aplica_desconto(): void
    {
        $this->entrarComo('gestor');

        $this->vender(5)->assertCreated();

        $this->assertEquals(19.0, (float) Venda::first()->valor_total);
        $this->assertSame(48, (int) $this->produto->fresh()->estoque);
    }

    private function permitirDescontoAoFuncionario(): User
    {
        $user = $this->entrarComo('funcionario');
        $user->givePermissionTo('vendas.desconto');

        return $user;
    }

    public function test_funcionario_com_permissao_aplica_ate_dez_por_cento(): void
    {
        $this->permitirDescontoAoFuncionario();

        $this->vender(2.40)->assertCreated();

        $this->assertEquals(21.6, (float) Venda::first()->valor_total);
    }

    public function test_funcionario_com_permissao_nao_passa_de_dez_por_cento(): void
    {
        $this->permitirDescontoAoFuncionario();

        $this->vender(2.41)->assertUnprocessable()
            ->assertJsonPath('errors.desconto.0', 'Seu perfil permite desconto de até 10% (R$ 2,40 nesta venda).');

        $this->assertSame(0, Venda::count());
        $this->assertSame(50, (int) $this->produto->fresh()->estoque);
    }

    public function test_gestor_passa_de_dez_por_cento(): void
    {
        $this->entrarComo('gestor');

        $this->vender(24)->assertCreated();

        $this->assertEquals(0.0, (float) Venda::first()->valor_total);
    }

    public function test_perfil_informa_o_desconto_maximo(): void
    {
        $this->entrarComo('funcionario');
        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.desconto_maximo_percentual', 0);

        $this->permitirDescontoAoFuncionario();
        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.desconto_maximo_percentual', 10);

        $this->entrarComo('gestor');
        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.desconto_maximo_percentual', 100);
    }

    public function test_permissao_de_desconto_aparece_no_gerenciamento_de_acessos(): void
    {
        $this->entrarComo('gestor');

        $permissoes = collect($this->getJson('/api/acessos/permissoes')->assertOk()->json('data'))->keyBy('id');

        $this->assertTrue($permissoes->has('vendas.desconto'));
        $this->assertSame('Vendas', $permissoes['vendas.desconto']['grupo']);
    }

    public function test_migration_cria_permissao_de_desconto_e_concede_ao_gestor(): void
    {
        Permission::query()->where('name', 'vendas.desconto')->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $migration = require database_path('migrations/2026_12_22_000002_add_sale_discount_permission.php');
        $migration->up();

        $this->assertTrue(Role::findByName('gestor', 'api')->hasPermissionTo('vendas.desconto'));
        $this->assertFalse(Role::findByName('funcionario', 'api')->hasPermissionTo('vendas.desconto'));
    }
}
