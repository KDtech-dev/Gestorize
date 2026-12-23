<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Venda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class RelatorioTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 13:30:00');
        $this->criarCenario();
    }

    private function venda(string $quando, float $valor, string $forma = 'pix', array $extra = []): void
    {
        Venda::forceCreate([
            'organization_id' => $this->organizacao->id, 'usuario_id' => $this->gestor->id, 'status' => 'concluida',
            'valor_total' => $valor, 'desconto' => 1.5, 'forma_pagamento' => $forma, 'vendido_em' => $quando, ...$extra,
        ]);
    }

    private function relatorio(string $periodo, string $tipo = 'vendas'): array
    {
        return $this->getJson("/api/relatorios?periodo={$periodo}&tipo={$tipo}")->assertOk()->json('data');
    }

    private function povoar(): void
    {
        $this->venda('2026-12-15 08:10:00', 10.10);
        $this->venda('2026-12-15 08:50:00', 20.20, 'dinheiro');
        $this->venda('2026-12-15 13:00:00', 5);
        $this->venda('2026-12-14 23:59:59', 100, 'credito');
        $this->venda('2026-12-10 12:00:00', 40);
        $this->venda('2026-03-02 12:00:00', 300);
        $this->venda('2026-12-15 09:00:00', 999, 'pix', ['status' => 'estornada']);
        $this->venda('2026-12-15 09:00:00', 999, 'pix', ['organization_id' => Organization::create(['name' => 'Loja B'])->id]);
    }

    public function test_vendas_de_hoje_por_faixa_de_horario(): void
    {
        $this->povoar();
        $dados = $this->relatorio('hoje');

        $this->assertEquals(3, $dados['totais']['vendas']);
        $this->assertEquals(35.3, $dados['totais']['faturamento_vendas']);
        $this->assertEquals(4.5, $dados['totais']['descontos_vendas']);
        $this->assertSame(['00h', '04h', '08h', '12h'], $dados['serie']['rotulos_vendas']);
        $this->assertEquals([0, 0, 2, 1], $dados['serie']['vendas']);
        $this->assertEquals([0, 0, 2, 1], $dados['serie']['valores']);
        $this->assertEquals([0, 0, 30.3, 5], $dados['serie']['faturamento']);
        $this->assertEquals([
            ['forma' => 'dinheiro', 'quantidade' => 1, 'valor' => 20.2],
            ['forma' => 'pix', 'quantidade' => 2, 'valor' => 15.1],
        ], $dados['totais']['formas_pagamento']);
    }

    public function test_vendas_da_semana_e_do_ano(): void
    {
        $this->povoar();
        $semana = $this->relatorio('semana', 'movimentacao');
        $ano = $this->relatorio('ano');

        $this->assertEquals([0, 1, 0, 0, 0, 1, 3], $semana['serie']['vendas']);
        $this->assertEquals([0, 40, 0, 0, 0, 100, 35.3], $semana['serie']['faturamento']);
        $this->assertEquals(6, $ano['totais']['vendas']);
        $this->assertEquals(475.3, $ano['metricas']['faturamento_vendas']['valor']);
        $this->assertCount(13, $ano['serie']['vendas']);
        $this->assertEquals([1, 5], [$ano['serie']['vendas'][3], $ano['serie']['vendas'][12]]);
        $this->assertEquals([1, 5], [$ano['serie']['valores'][3], $ano['serie']['valores'][12]]);
    }
}
