<?php

namespace Tests\Feature;

use App\Models\Fornecedor;
use App\Models\Produto;
use App\Models\Venda;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class PreservacaoDeHistoricoTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
        $this->gestor->givePermissionTo(['clientes.excluir', 'produtos.excluir', 'fornecedores.excluir', 'orcamentos.excluir']);
        $this->entrar($this->gestor);
    }

    private function fornecedor(): Fornecedor
    {
        return Fornecedor::findOrFail($this->postJson('/api/fornecedores', $this->dadosFornecedor())->assertCreated()->json('data.id'));
    }

    public function test_fornecedor_com_produtos_nao_e_excluido(): void
    {
        $fornecedor = $this->fornecedor();
        $produto = $this->produto(['fornecedor_id' => $fornecedor->id]);
        $this->orcamento($this->cliente(), $produto);

        $this->deleteJson("/api/fornecedores/{$fornecedor->id}")
            ->assertUnprocessable()->assertJsonValidationErrors('fornecedor');

        $this->assertModelExists($fornecedor);
        $this->assertModelExists($produto);
        $this->assertDatabaseCount('orcamento_produtos', 1);
    }

    public function test_fornecedor_sem_produtos_e_excluido(): void
    {
        $fornecedor = $this->fornecedor();

        $this->deleteJson("/api/fornecedores/{$fornecedor->id}")->assertOk();

        $this->assertModelMissing($fornecedor);
    }

    public function test_o_banco_recusa_apagar_fornecedor_e_categoria_com_produtos(): void
    {
        $fornecedor = $this->fornecedor();
        $produto = $this->produto(['fornecedor_id' => $fornecedor->id]);

        foreach (['fornecedores' => $fornecedor->id, 'categorias' => $produto->categoria_id] as $tabela => $id) {
            try {
                DB::table($tabela)->where('id', $id)->delete();
                $this->fail("O banco permitiu apagar {$tabela} com produtos.");
            } catch (QueryException) {
                $this->assertDatabaseHas('produtos', ['id' => $produto->id]);
            }
        }
    }

    public function test_produto_em_orcamento_aberto_nao_e_excluido(): void
    {
        $produto = $this->produto();
        $this->orcamento($this->cliente(), $produto);

        $this->deleteJson("/api/produtos/{$produto->id}")->assertUnprocessable()->assertJsonValidationErrors('produto');

        $this->assertModelExists($produto);
    }

    public function test_produto_vendido_e_arquivado_e_a_venda_continua_estornavel(): void
    {
        $produto = $this->produto(['estoque' => 10]);
        $vendaId = $this->vender($produto, 4)->assertCreated()->json('data.id');

        $this->deleteJson("/api/produtos/{$produto->id}")->assertOk();

        $this->assertSoftDeleted($produto);
        $this->getJson("/api/produtos/{$produto->id}")->assertNotFound();
        $this->assertSame([], $this->getJson('/api/produtos')->json('data'));
        $this->vender($produto)->assertUnprocessable();
        $this->assertDatabaseHas('venda_itens', ['venda_id' => $vendaId, 'produto_id' => $produto->id]);
        $this->estornar($vendaId)->assertOk();
        $this->assertEquals(10, Produto::withTrashed()->find($produto->id)->estoque);
    }

    public function test_produto_sem_historico_e_apagado(): void
    {
        $produto = $this->produto();

        $this->deleteJson("/api/produtos/{$produto->id}")->assertOk();

        $this->assertDatabaseMissing('produtos', ['id' => $produto->id]);
    }

    public function test_codigo_do_fabricante_volta_a_ficar_livre_quando_o_produto_e_arquivado(): void
    {
        $id = $this->postJson('/api/produtos', $this->dadosProduto(['codigos_barras' => ['7891234567895']]))->json('data.id');
        $this->vender(Produto::findOrFail($id))->assertCreated();
        $this->deleteJson("/api/produtos/{$id}")->assertOk();

        $this->postJson('/api/produtos', $this->dadosProduto(['codigos_barras' => ['7891234567895']]))->assertCreated();
    }

    public function test_cliente_com_orcamento_vendido_nao_e_excluido(): void
    {
        $cliente = $this->cliente();
        $produto = $this->produto();
        $orcamento = $this->orcamento($cliente, $produto, 1, true);
        $this->vender($produto, 1, ['orcamento_id' => $orcamento->id])->assertCreated();

        $this->deleteJson("/api/clientes/{$cliente->id}")->assertUnprocessable()->assertJsonValidationErrors('cliente');

        $this->assertModelExists($orcamento);
        $this->assertSame($orcamento->id, Venda::first()->orcamento_id);
    }

    public function test_cliente_sem_historico_e_excluido(): void
    {
        $cliente = $this->cliente();

        $this->deleteJson("/api/clientes/{$cliente->id}")->assertOk();

        $this->assertModelMissing($cliente);
    }
}
