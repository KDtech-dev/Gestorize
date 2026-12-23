<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class FornecedorTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    public function test_edita_mantendo_o_proprio_cnpj_e_email(): void
    {
        $dados = $this->dadosFornecedor();
        $id = $this->postJson('/api/fornecedores', $dados)->assertCreated()->json('data.id');

        $this->putJson("/api/fornecedores/{$id}", [...$dados, 'nome' => 'Novo nome'])
            ->assertOk()->assertJsonPath('data.nome', 'Novo nome');
    }

    public function test_nao_aceita_cnpj_de_outro_fornecedor(): void
    {
        $primeiro = $this->dadosFornecedor();
        $this->postJson('/api/fornecedores', $primeiro)->assertCreated();
        $id = $this->postJson('/api/fornecedores', $this->dadosFornecedor())->json('data.id');

        $this->putJson("/api/fornecedores/{$id}", ['cnpj' => $primeiro['cnpj']])
            ->assertUnprocessable()->assertJsonValidationErrors('cnpj');
    }
}
