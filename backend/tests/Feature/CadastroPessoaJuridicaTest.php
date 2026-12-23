<?php

namespace Tests\Feature;

use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class CadastroPessoaJuridicaTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    public function test_cadastra_pessoa_juridica_sem_endereco(): void
    {
        $dados = $this->dadosPj();

        $id = $this->postJson('/api/clientes', $dados)->assertCreated()
            ->assertJsonPath('data.pj.cnpj', $dados['pj']['cnpj'])->json('data.id');

        $this->assertDatabaseHas('clientes_pj', ['cliente_id' => $id, 'razao_social' => 'Empresa Ltda']);
    }

    public function test_cadastra_pessoa_juridica_com_endereco_no_cliente(): void
    {
        $id = $this->postJson('/api/clientes', $this->dadosPj(['endereco' => $this->endereco()]))
            ->assertCreated()->assertJsonPath('data.endereco.cidade', 'Montes Claros')->json('data.id');

        $this->getJson("/api/clientes/{$id}")->assertOk()->assertJsonPath('data.endereco.logradouro', 'Rua A');
    }

    public function test_edita_pessoa_juridica_mantendo_o_cnpj(): void
    {
        $dados = $this->dadosPj();
        $id = $this->postJson('/api/clientes', $dados)->json('data.id');

        $this->putJson("/api/clientes/{$id}", ['nome' => 'Novo nome', 'pj' => [...$dados['pj'], 'razao_social' => 'Nova Razão']])
            ->assertOk()->assertJsonPath('data.pj.razao_social', 'Nova Razão');
    }

    public function test_apagar_o_endereco_nao_apaga_os_dados_da_empresa(): void
    {
        $id = $this->postJson('/api/clientes', $this->dadosPj(['endereco' => $this->endereco()]))->json('data.id');
        $enderecoId = Cliente::findOrFail($id)->endereco_id;
        DB::table('clientes_pj')->where('cliente_id', $id)->update(['endereco_id' => $enderecoId]);

        DB::table('enderecos')->where('id', $enderecoId)->delete();

        $this->assertDatabaseHas('clientes_pj', ['cliente_id' => $id, 'endereco_id' => null]);
    }
}
