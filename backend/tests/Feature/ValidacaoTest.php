<?php

namespace Tests\Feature;

use App\Models\Fornecedor;
use App\Models\Funcionario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class ValidacaoTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    public function test_endereco_de_fornecedor_e_gravado_e_editado(): void
    {
        $id = $this->postJson('/api/fornecedores', $this->dadosFornecedor(['endereco' => $this->endereco()]))->assertCreated()->json('data.id');
        $this->assertSame('Rua A', Fornecedor::findOrFail($id)->endereco->logradouro);

        $this->putJson("/api/fornecedores/{$id}", ['endereco' => ['cidade' => 'Bocaiúva', 'cep' => '39390-000']])->assertOk();
        $endereco = Fornecedor::findOrFail($id)->endereco;
        $this->assertSame(['Bocaiúva', '39390000', 'Rua A'], [$endereco->cidade, $endereco->cep, $endereco->logradouro]);
    }

    public function test_endereco_de_funcionario_e_gravado_e_editado(): void
    {
        $id = $this->postJson('/api/funcionarios', $this->dadosFuncionario(['endereco' => $this->endereco()]))->assertCreated()->json('data.id');
        $this->assertSame('Montes Claros', Funcionario::findOrFail($id)->endereco->cidade);

        $this->putJson("/api/funcionarios/{$id}", ['endereco' => ['bairro' => 'Novo']])->assertOk()->assertJsonPath('data.endereco.bairro', 'Novo');
    }

    public function test_endereco_todo_em_branco_nao_cria_registro(): void
    {
        $vazio = array_fill_keys(['cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'estado'], '');

        $this->postJson('/api/fornecedores', $this->dadosFornecedor(['endereco' => $vazio]))->assertCreated()->assertJsonPath('data.endereco_id', null);
        $this->assertDatabaseCount('enderecos', 0);
    }

    public function test_endereco_parcial_de_cliente_e_aceito(): void
    {
        $this->postJson('/api/clientes', $this->dadosPf(['endereco' => ['cidade' => 'Montes Claros']]))
            ->assertCreated()->assertJsonPath('data.endereco.cidade', 'Montes Claros');
    }

    public function test_produto_sem_categoria_e_aceito(): void
    {
        $this->postJson('/api/produtos', $this->dadosProduto(['categoria_id' => null]))->assertCreated()->assertJsonPath('data.categoria_id', null);
    }

    public function test_margem_alta_e_aceita_e_valores_fora_da_coluna_sao_recusados(): void
    {
        $this->postJson('/api/produtos', $this->dadosProduto(['porcentagem_lucro' => 1500]))->assertCreated();

        foreach (['preco_custo' => 1e12, 'preco_venda' => 1e12, 'porcentagem_lucro' => 1e7, 'estoque' => 1e10] as $campo => $valor) {
            $this->postJson('/api/produtos', $this->dadosProduto([$campo => $valor]))->assertUnprocessable()->assertJsonValidationErrors($campo);
        }
    }

    public function test_total_acima_do_limite_e_recusado(): void
    {
        $produto = $this->produto(['estoque' => 999999999, 'preco_venda' => 99999999]);

        $this->vender($produto, 999999)->assertUnprocessable();
        $this->postJson('/api/orcamentos', [
            'titulo' => 'Grande', 'cliente_id' => $this->cliente()->id,
            'itens' => [['produto_id' => $produto->id, 'quantidade' => 999999]],
        ])->assertUnprocessable();
        $this->assertDatabaseCount('vendas', 0);
        $this->assertDatabaseCount('orcamentos', 0);
    }

    public function test_produto_vencido_continua_editavel(): void
    {
        $ontem = now()->subDay()->toDateString();
        $produto = $this->produto(['data_entrada' => now()->subMonth()->toDateString(), 'validade' => $ontem]);
        $rota = "/api/produtos/{$produto->id}";

        $this->putJson($rota, ['nome' => 'Vencido', 'validade' => $ontem])->assertOk();
        $this->putJson($rota, ['validade' => now()->subDays(2)->toDateString()])->assertJsonValidationErrors('validade');
        $this->putJson($rota, ['validade' => now()->addMonth()->toDateString()])->assertOk();
        $this->postJson('/api/produtos', $this->dadosProduto(['data_entrada' => now()->subMonth()->toDateString(), 'validade' => $ontem]))
            ->assertJsonValidationErrors('validade');
    }

    public function test_lista_de_funcionarios_informa_a_paginacao(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->usuario('funcionario');
        }

        foreach (['funcionarios', 'users'] as $rota) {
            $primeira = $this->getJson("/api/{$rota}")->assertOk()
                ->assertJsonPath('meta.last_page', 2)->assertJsonPath('meta.total', 22)->assertJsonCount(15, 'data');
            $segunda = $this->getJson("/api/{$rota}?page=2")->assertOk()->assertJsonCount(7, 'data');
            $ids = [...array_column($primeira->json('data'), 'id'), ...array_column($segunda->json('data'), 'id')];
            $this->assertCount(22, array_unique($ids));
        }
    }
}
