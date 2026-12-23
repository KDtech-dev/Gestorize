<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Organization;
use App\Models\Venda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class ListagemTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    private function povoar(int $quantidade): void
    {
        for ($i = 0; $i < $quantidade; $i++) {
            $produto = $this->produto(['nome' => 'Produto '.Str::random(5)]);
            $produto->imagens()->create(['caminho' => "produtos/{$produto->id}.jpg", 'principal' => true]);
            $this->postJson('/api/clientes', $this->dadosPf())->assertCreated();
            $this->postJson('/api/fornecedores', $this->dadosFornecedor())->assertCreated();
            $this->orcamento($this->cliente(), $produto);
            $this->vender($produto)->assertCreated();
            $this->usuario('funcionario');
            $this->postJson('/api/etiquetas/operacoes', [
                'tipo' => 'selecionados', 'idempotency_key' => (string) Str::uuid(),
                'itens' => [['produto_id' => $produto->id, 'quantidade' => 1]],
            ])->assertCreated();
        }
    }

    private function consultas(string $rota): int
    {
        $this->entrar($this->gestor);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($rota)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    public static function rotas(): array
    {
        return array_map(fn ($rota) => [$rota], [
            '/api/produtos', '/api/etiquetas/produtos', '/api/etiquetas/historico', '/api/clientes', '/api/fornecedores',
            '/api/orcamentos', '/api/vendas', '/api/funcionarios', '/api/users', '/api/dashboard/resumo',
        ]);
    }

    #[DataProvider('rotas')]
    public function test_numero_de_consultas_nao_cresce_com_os_registros(string $rota): void
    {
        $this->povoar(2);
        $this->consultas($rota);
        $poucos = $this->consultas($rota);
        $this->povoar(4);
        $this->consultas($rota);

        $this->assertSame($poucos, $this->consultas($rota));
    }

    public function test_sem_por_pagina_a_lista_completa_continua_disponivel(): void
    {
        foreach (range(1, 12) as $i) {
            $this->produto(['nome' => "Produto {$i}"]);
        }

        $this->getJson('/api/produtos')->assertOk()->assertJsonCount(12, 'data')->assertJsonPath('meta', null);
        $this->getJson('/api/produtos?por_pagina=5&page=3')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 12)->assertJsonPath('meta.last_page', 3);
        $this->getJson('/api/produtos?por_pagina=1000')->assertUnprocessable();
    }

    public function test_busca_e_filtros_de_produtos(): void
    {
        $this->produto(['nome' => 'Caderno azul', 'estoque' => 0, 'validade' => now()->subDay()->toDateString()]);
        $this->produto(['nome' => 'Caneta', 'codigo_barras' => '789123', 'validade' => now()->addDay()->toDateString()]);

        $this->getJson('/api/produtos?busca=CADERNO')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Caderno azul');
        $this->getJson('/api/produtos?busca=789123')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Caneta');
        $this->getJson('/api/produtos?estoque=sem')->assertJsonCount(1, 'data');
        $this->getJson('/api/produtos?validade=vencidos')->assertJsonPath('data.0.nome', 'Caderno azul');
        $this->getJson('/api/produtos?validade=em_dia')->assertJsonPath('data.0.nome', 'Caneta');
        $this->getJson('/api/produtos?validade=sem_validade')->assertJsonCount(0, 'data');
    }

    public function test_busca_de_clientes_por_documento_com_ou_sem_pontuacao(): void
    {
        $dados = $this->dadosPf(['nome' => 'Maria']);
        $this->postJson('/api/clientes', $dados)->assertCreated();
        $this->postJson('/api/clientes', $this->dadosPj(['nome' => 'Mercado']))->assertCreated();
        $cpf = $dados['pf']['cpf'];
        $formatado = substr($cpf, 0, 3).'.'.substr($cpf, 3, 3).'.'.substr($cpf, 6, 3).'-'.substr($cpf, 9);

        $this->getJson('/api/clientes?busca='.urlencode($formatado))->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Maria');
        $this->getJson('/api/clientes?tipo=pj&busca=empresa')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Mercado');
    }

    public function test_busca_nao_alcanca_outra_organizacao(): void
    {
        $outra = Organization::create(['name' => 'Loja B']);
        Cliente::forceCreate(['nome' => 'Alheio', 'tipo' => 'pf', 'organization_id' => $outra->id]);
        $this->cliente();

        $this->getJson('/api/clientes?busca=Alheio')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/clientes?por_pagina=10&busca=e')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/dashboard/resumo')->assertJsonPath('data.clientes', 1);
    }

    public function test_vendas_filtradas_e_limitadas_ao_proprio_vendedor(): void
    {
        $produto = $this->produto();
        $doGestor = $this->vender($produto)->assertCreated()->json('data.id');
        $this->entrar($this->funcionario);
        $propria = $this->vender($produto, 2)->assertCreated()->json('data.id');

        $this->getJson('/api/vendas/minhas?por_pagina=10')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $propria);
        $this->getJson("/api/vendas/minhas?id={$doGestor}")->assertJsonCount(0, 'data');

        $this->entrar($this->gestor);
        $this->getJson("/api/vendas?id={$doGestor}")->assertJsonCount(1, 'data');
        $this->getJson('/api/vendas?inicio='.now()->addDay()->toDateString())->assertJsonCount(0, 'data');
        $this->getJson('/api/vendas?fim='.now()->toDateString())->assertJsonCount(2, 'data');
    }

    public function test_resumo_soma_so_as_vendas_concluidas_de_hoje(): void
    {
        $produto = $this->produto(['preco_venda' => 10]);
        $this->vender($produto, 2)->assertCreated();
        $estornada = $this->vender($produto, 3)->assertCreated()->json('data.id');
        $this->estornar($estornada)->assertOk();
        $antiga = $this->vender($produto, 4)->assertCreated()->json('data.id');
        Venda::whereKey($antiga)->update(['vendido_em' => now()->subDay()]);

        $resumo = $this->getJson('/api/dashboard/resumo')->assertOk()->json('data.vendas_hoje');

        $this->assertEquals(1, $resumo['quantidade']);
        $this->assertEquals(20, $resumo['faturamento']);
        $this->assertCount(1, $resumo['operadores']);
    }

    public function test_orcamento_ja_vendido_nao_aparece_como_vendavel(): void
    {
        $produto = $this->produto();
        $cliente = $this->cliente();
        $aprovado = $this->orcamento($cliente, $produto, 1, true);
        $vendido = $this->orcamento($cliente, $produto, 1, true);
        $this->orcamento($cliente, $produto);
        $this->vender($produto, 1, ['orcamento_id' => $vendido->id, 'cliente_id' => $cliente->id])->assertCreated();

        $this->getJson('/api/orcamentos?vendavel=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $aprovado->id);
    }
}
