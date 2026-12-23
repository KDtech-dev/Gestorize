<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Venda;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class IdempotenciaDeVendaTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    public function test_repetir_o_envio_devolve_a_mesma_venda_sem_nova_baixa(): void
    {
        $produto = $this->produto(['estoque' => 5]);
        $chave = ['idempotency_key' => (string) Str::uuid()];

        $primeira = $this->vender($produto, 5, $chave)->assertCreated()->json('data.id');
        $this->vender($produto, 5, $chave)->assertOk()->assertJsonPath('data.id', $primeira);

        $this->assertDatabaseCount('vendas', 1);
        $this->assertEquals(0, $produto->fresh()->estoque);
    }

    public function test_repetir_venda_de_orcamento_devolve_a_mesma_venda(): void
    {
        $produto = $this->produto();
        $orcamento = $this->orcamento($this->cliente(), $produto, 2, true);
        $dados = ['orcamento_id' => $orcamento->id, 'idempotency_key' => (string) Str::uuid()];

        $primeira = $this->vender($produto, 2, $dados)->assertCreated()->json('data.id');

        $this->vender($produto, 2, $dados)->assertOk()->assertJsonPath('data.id', $primeira);
    }

    public function test_mesma_chave_com_outro_conteudo_e_recusada(): void
    {
        $produto = $this->produto(['estoque' => 10]);
        $chave = ['idempotency_key' => (string) Str::uuid()];
        $this->vender($produto, 1, $chave)->assertCreated();

        $this->vender($produto, 2, $chave)->assertConflict();

        $this->assertEquals(9, $produto->fresh()->estoque);
    }

    public function test_chaves_diferentes_ou_ausentes_geram_vendas_diferentes(): void
    {
        $produto = $this->produto(['estoque' => 10]);
        foreach ([['idempotency_key' => (string) Str::uuid()], ['idempotency_key' => (string) Str::uuid()], [], []] as $extra) {
            $this->vender($produto, 1, $extra)->assertCreated();
        }

        $this->assertDatabaseCount('vendas', 4);
    }

    public function test_venda_recusada_nao_consome_a_chave(): void
    {
        $produto = $this->produto(['estoque' => 1]);
        $chave = ['idempotency_key' => (string) Str::uuid()];
        $this->vender($produto, 3, $chave)->assertUnprocessable();

        $this->vender($produto, 1, $chave)->assertCreated();
    }

    public function test_a_chave_vale_por_organizacao_e_o_banco_impede_repeticao(): void
    {
        $chave = (string) Str::uuid();
        $this->vender($this->produto(), 1, ['idempotency_key' => $chave])->assertCreated();
        $outra = Organization::create(['name' => 'Loja B']);
        $produtoB = $this->produto(['organization_id' => $outra->id]);
        $produtoB->forceFill(['organization_id' => $outra->id])->save();
        $this->entrar($this->usuario('gestor', $outra));
        $this->vender($produtoB, 1, ['idempotency_key' => $chave])->assertCreated();

        $this->expectException(UniqueConstraintViolationException::class);
        Venda::create(['idempotency_key' => $chave, 'valor_total' => 0, 'vendido_em' => now()]);
    }
}
