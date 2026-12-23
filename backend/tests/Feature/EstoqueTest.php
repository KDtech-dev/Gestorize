<?php

namespace Tests\Feature;

use App\Models\MovimentacaoEstoque;
use App\Models\Organization;
use App\Models\Produto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class EstoqueTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    private function ajustar(Produto $produto, array $dados)
    {
        return $this->postJson("/api/produtos/{$produto->id}/estoque/ajustes", ['motivo' => 'Conferência', ...$dados]);
    }

    public function test_formulario_aberto_antes_de_uma_venda_nao_desfaz_a_baixa(): void
    {
        $produto = $this->produto(['estoque' => 10]);
        $formularioAntigo = ['nome' => 'Nome editado', 'estoque' => 10];
        $this->vender($produto, 4)->assertCreated();

        $this->putJson("/api/produtos/{$produto->id}", $formularioAntigo)
            ->assertUnprocessable()->assertJsonValidationErrors('estoque');

        $this->assertEquals(6, $produto->fresh()->estoque);
    }

    public function test_edicao_comum_nao_mexe_no_estoque(): void
    {
        $produto = $this->produto(['estoque' => 10]);

        $this->putJson("/api/produtos/{$produto->id}", ['nome' => 'Novo'])->assertOk()->assertJsonPath('data.estoque', 10);
        $this->putJson("/api/produtos/{$produto->id}", ['nome' => 'Outro', 'estoque' => 10])->assertOk();

        $this->assertDatabaseCount('movimentacoes_estoque', 0);
    }

    public function test_cadastro_venda_estorno_e_ajuste_ficam_no_historico(): void
    {
        $id = $this->postJson('/api/produtos', $this->dadosProduto(['estoque' => 10]))->assertCreated()->json('data.id');
        $produto = Produto::findOrFail($id);
        $vendaId = $this->vender($produto, 4)->assertCreated()->json('data.id');
        $this->estornar($vendaId)->assertOk();
        $this->ajustar($produto, ['tipo' => 'saida', 'quantidade' => 3, 'motivo' => 'Quebra'])->assertOk()->assertJsonPath('data.estoque', 7);

        $historico = collect($this->getJson("/api/produtos/{$id}/estoque/movimentacoes")->assertOk()
            ->assertJsonPath('meta.total', 4)->json('data'))->keyBy('tipo');

        $this->assertEquals([0, 10], [$historico['cadastro']['saldo_anterior'], $historico['cadastro']['saldo_novo']]);
        $this->assertEquals([-4, 6, $vendaId], [$historico['venda']['quantidade'], $historico['venda']['saldo_novo'], $historico['venda']['venda_id']]);
        $this->assertEquals([4, 10], [$historico['estorno']['quantidade'], $historico['estorno']['saldo_novo']]);
        $this->assertEquals([-3, 7, 'Quebra', $this->gestor->name], [
            $historico['saida']['quantidade'], $historico['saida']['saldo_novo'], $historico['saida']['motivo'], $historico['saida']['usuario'],
        ]);
    }

    public function test_contagem_recusa_saldo_que_mudou_no_meio_do_caminho(): void
    {
        $produto = $this->produto(['estoque' => 10]);
        $this->vender($produto, 4)->assertCreated();

        $this->ajustar($produto, ['tipo' => 'contagem', 'quantidade' => 9, 'estoque_esperado' => 10])->assertConflict();
        $this->assertEquals(6, $produto->fresh()->estoque);

        $this->ajustar($produto, ['tipo' => 'contagem', 'quantidade' => 5, 'estoque_esperado' => 6])->assertOk();
        $this->assertEquals(5, $produto->fresh()->estoque);
        $this->ajustar($produto, ['tipo' => 'contagem', 'quantidade' => 0, 'estoque_esperado' => 5])->assertOk();
    }

    public function test_ajuste_exige_motivo_saldo_e_permissao(): void
    {
        $produto = $this->produto(['estoque' => 2]);

        $this->ajustar($produto, ['tipo' => 'entrada', 'quantidade' => 1, 'motivo' => ''])->assertJsonValidationErrors('motivo');
        $this->ajustar($produto, ['tipo' => 'saida', 'quantidade' => 3])->assertUnprocessable();
        $this->ajustar($produto, ['tipo' => 'contagem', 'quantidade' => 3])->assertJsonValidationErrors('estoque_esperado');
        $this->entrar($this->funcionario);
        $this->ajustar($produto, ['tipo' => 'entrada', 'quantidade' => 1])->assertForbidden();
        $this->getJson("/api/produtos/{$produto->id}/estoque/movimentacoes")->assertForbidden();

        $this->assertEquals(2, $produto->fresh()->estoque);
        $this->assertSame(0, MovimentacaoEstoque::count());
    }

    public function test_outra_organizacao_nao_ajusta_nem_ve_o_historico(): void
    {
        $produto = $this->produto();
        $this->entrar($this->usuario('gestor', Organization::create(['name' => 'Loja B'])));

        $this->ajustar($produto, ['tipo' => 'entrada', 'quantidade' => 1])->assertNotFound();
        $this->getJson("/api/produtos/{$produto->id}/estoque/movimentacoes")->assertNotFound();
    }

    public function test_quantidade_fracionada_e_preservada_do_cadastro_ao_estorno(): void
    {
        $dados = $this->dadosProduto(['estoque' => 10.5, 'preco_venda' => 12, 'unidade_medida_id' => $this->unidade('KG', 'Quilograma')->id]);
        $id = $this->postJson('/api/produtos', $dados)->assertCreated()->assertJsonPath('data.estoque', 10.5)->json('data.id');
        $produto = Produto::findOrFail($id);

        $venda = $this->vender($produto, 0.35)->assertCreated()->json('data');
        $this->assertEquals(0.35, $venda['itens'][0]['quantidade']);
        $this->assertEquals(4.2, $venda['valor_total']);
        $this->assertEquals(10.15, $produto->fresh()->estoque);

        $orcamento = $this->orcamento($this->cliente(), $produto, 1.255, true);
        $this->assertEquals(1.255, $orcamento->itens->first()->quantidade);
        $this->assertEquals(15.06, $orcamento->valor_total);
        $this->vender($produto, 1.255, ['orcamento_id' => $orcamento->id])->assertCreated();

        $this->estornar($venda['id'])->assertOk();
        $this->assertEquals(9.245, $produto->fresh()->estoque);
    }

    public function test_unidade_inteira_recusa_fracao(): void
    {
        $produto = $this->produto();

        $this->vender($produto, 1.5)->assertUnprocessable()->assertJsonValidationErrors('itens.0.quantidade');
        $this->postJson('/api/produtos', $this->dadosProduto(['estoque' => 10.5]))->assertJsonValidationErrors('estoque');
        $this->ajustar($produto, ['tipo' => 'entrada', 'quantidade' => 0.5])->assertJsonValidationErrors('quantidade');
        $quilo = $this->unidade('KG', 'Quilograma');
        $fracionado = $this->produto(['estoque' => 1.5, 'unidade_medida_id' => $quilo->id]);
        $this->putJson("/api/produtos/{$fracionado->id}", ['unidade_medida_id' => $produto->unidade_medida_id])->assertJsonValidationErrors('unidade_medida_id');
        $this->vender($fracionado, 0.0001)->assertJsonValidationErrors('itens.0.quantidade');
        $this->vender($fracionado, 0)->assertJsonValidationErrors('itens.0.quantidade');
    }
}
