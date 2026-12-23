<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Produto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class EtiquetaTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    private function gerar(array $dados, ?string $chave = null): TestResponse
    {
        return $this->postJson('/api/etiquetas/operacoes', ['idempotency_key' => $chave ?? (string) Str::uuid(), ...$dados]);
    }

    private function item(Produto $produto, int $quantidade = 1): array
    {
        return ['produto_id' => $produto->id, 'quantidade' => $quantidade];
    }

    private function situacao(Produto $produto): string
    {
        return collect($this->getJson('/api/etiquetas/produtos')->assertOk()->json('data'))
            ->firstWhere('id', $produto->id)['etiqueta_status'];
    }

    public function test_so_a_confirmacao_marca_a_etiqueta_como_impressa(): void
    {
        $produto = $this->produto();
        $id = $this->gerar(['tipo' => 'selecionados', 'itens' => [$this->item($produto, 3)]])
            ->assertCreated()->assertJsonPath('data.status', 'aguardando_confirmacao')
            ->assertJsonPath('data.total_etiquetas', 3)->json('data.id');

        $this->assertNotEmpty($produto->fresh()->codigo_barras);
        $this->assertSame('pendente', $this->situacao($produto));

        $this->postJson("/api/etiquetas/operacoes/{$id}/concluir")->assertOk()->assertJsonPath('data.status', 'concluida');
        $this->assertSame('impresso', $this->situacao($produto));
        $this->postJson("/api/etiquetas/operacoes/{$id}/concluir")->assertOk();

        $produto->fresh()->update(['preco_venda' => 99]);
        $this->assertSame('pendente', $this->situacao($produto));
    }

    public function test_repetir_a_chave_devolve_a_mesma_operacao(): void
    {
        $chave = (string) Str::uuid();
        $dados = ['tipo' => 'selecionados', 'itens' => [$this->item($this->produto())]];

        $id = $this->gerar($dados, $chave)->assertCreated()->json('data.id');
        $this->gerar($dados, $chave)->assertOk()->assertJsonPath('data.id', $id);

        $this->assertSame(1, DB::table('etiqueta_operacoes')->count());
    }

    public function test_pendentes_ignora_o_que_ja_foi_impresso(): void
    {
        $impresso = $this->produto(['nome' => 'Impresso']);
        $id = $this->gerar(['tipo' => 'selecionados', 'itens' => [$this->item($impresso)]])->json('data.id');
        $this->postJson("/api/etiquetas/operacoes/{$id}/concluir")->assertOk();
        $this->gerar(['tipo' => 'pendentes'])->assertUnprocessable();

        $novo = $this->produto(['nome' => 'Novo']);
        $this->gerar(['tipo' => 'pendentes'])->assertCreated()
            ->assertJsonCount(1, 'data.itens')->assertJsonPath('data.itens.0.produto_id', $novo->id);
        $this->gerar(['tipo' => 'todos'])->assertCreated()->assertJsonPath('data.total_produtos', 2);
    }

    public function test_operacao_cancelada_nao_pode_ser_concluida(): void
    {
        $id = $this->gerar(['tipo' => 'todos', 'itens' => [$this->item($this->produto())]])->json('data.id');

        $this->postJson("/api/etiquetas/operacoes/{$id}/cancelar")->assertOk()->assertJsonPath('data.status', 'cancelada');
        $this->postJson("/api/etiquetas/operacoes/{$id}/concluir")->assertUnprocessable();
    }

    public function test_operacoes_ficam_restritas_a_organizacao(): void
    {
        $produto = $this->produto();
        $id = $this->gerar(['tipo' => 'selecionados', 'itens' => [$this->item($produto)]])->json('data.id');
        $outra = Organization::create(['name' => 'Loja B']);
        $this->entrar($this->usuario('gestor', $outra));

        $this->getJson('/api/etiquetas/historico')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson("/api/etiquetas/operacoes/{$id}/concluir")->assertNotFound();
        $this->postJson("/api/etiquetas/operacoes/{$id}/cancelar")->assertNotFound();
        $this->gerar(['tipo' => 'selecionados', 'itens' => [$this->item($produto)]])->assertUnprocessable();
    }
}
