<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class UsersTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    public function test_cria_usuario_com_funcionario_e_endereco(): void
    {
        $dados = $this->dadosFuncionario();

        $this->postJson('/api/users', [
            ...collect($dados)->except(['cpf', 'data_nascimento'])->all(),
            'funcionario' => ['cpf' => $dados['cpf'], 'data_nascimento' => '1990-01-01', 'telefone' => '38999999999'],
            'endereco' => $this->endereco(['cep' => '39400-000']),
        ])->assertCreated()->assertJsonPath('data.role', 'funcionario');

        $usuario = User::where('email', $dados['email'])->firstOrFail();
        $this->assertTrue($usuario->must_change_password);
        $this->assertSame($dados['cpf'], $usuario->funcionario->cpf);
        $this->assertSame('Montes Claros', $usuario->funcionario->endereco->cidade);
    }

    public function test_edita_mantendo_o_proprio_email(): void
    {
        $this->putJson("/api/users/{$this->gestor->id}", ['name' => 'Novo Nome', 'email' => $this->gestor->email])
            ->assertOk()->assertJsonPath('data.name', 'Novo Nome');
    }
}
