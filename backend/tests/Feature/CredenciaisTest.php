<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class CredenciaisTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    private function perfil(array $extra = []): array
    {
        return ['name' => $this->funcionario->name, 'email' => $this->funcionario->email, ...$extra];
    }

    public function test_perfil_exige_a_senha_atual_para_trocar_senha_ou_email(): void
    {
        $this->entrar($this->funcionario);

        foreach ([['password' => 'outraSenha1'], ['email' => 'novo@example.com'], ['password' => 'outraSenha1', 'current_password' => 'errada']] as $dados) {
            $this->putJson('/api/me', $this->perfil($dados))->assertUnprocessable()->assertJsonValidationErrors('current_password');
        }

        $usuario = $this->funcionario->fresh();
        $this->assertTrue(Hash::check('senhaInicial1', $usuario->password));
        $this->assertSame($this->funcionario->email, $usuario->email);
    }

    public function test_perfil_muda_nome_e_telefone_sem_pedir_a_senha(): void
    {
        $this->entrar($this->funcionario);

        $this->putJson('/api/me', $this->perfil(['name' => 'Nome Novo', 'funcionario' => ['telefone' => '38999990000']]))
            ->assertOk()->assertJsonPath('data.name', 'Nome Novo');
    }

    public function test_trocar_a_propria_senha_derruba_as_outras_sessoes(): void
    {
        $antiga = $this->token($this->funcionario);
        $atual = $this->token($this->funcionario);

        $this->comToken($atual, 'PUT', '/api/me', $this->perfil(['password' => 'outraSenha1', 'current_password' => 'senhaInicial1']))->assertOk();

        $this->comToken($antiga, 'GET', '/api/me')->assertUnauthorized();
        $this->comToken($atual, 'GET', '/api/me')->assertOk();
        $this->token($this->funcionario, 'outraSenha1');
    }

    public function test_senha_ou_email_redefinidos_pelo_gestor_derrubam_todas_as_sessoes(): void
    {
        foreach ([['password' => 'redefinida1', 'password_confirmation' => 'redefinida1'], ['email' => 'outro@example.com']] as $dados) {
            $pessoa = $this->usuario('funcionario');
            $token = $this->token($pessoa);
            $this->flushHeaders()->entrar($this->gestor);

            $this->putJson("/api/funcionarios/{$pessoa->id}", $dados)->assertOk();

            $this->comToken($token, 'GET', '/api/me')->assertUnauthorized();
            $this->flushHeaders();
        }
    }

    public function test_edicao_comum_nao_derruba_a_sessao(): void
    {
        $token = $this->token($this->funcionario);
        $this->entrar($this->gestor);

        $this->putJson("/api/funcionarios/{$this->funcionario->id}", ['name' => 'Outro Nome', 'email' => $this->funcionario->email])->assertOk();

        $this->comToken($token, 'GET', '/api/me')->assertOk();
    }

    public function test_primeiro_acesso_derruba_as_outras_sessoes(): void
    {
        $this->funcionario->forceFill(['must_change_password' => true])->save();
        $antiga = $this->token($this->funcionario);
        $atual = $this->token($this->funcionario);

        $this->comToken($atual, 'POST', '/api/primeiro-acesso/alterar-senha', [
            'current_password' => 'senhaInicial1', 'password' => 'senhaSoMinha1', 'password_confirmation' => 'senhaSoMinha1',
        ])->assertOk();

        $this->comToken($antiga, 'GET', '/api/me')->assertUnauthorized();
        $this->comToken($atual, 'GET', '/api/me')->assertOk();
    }

    public function test_a_propria_senha_em_funcionarios_tambem_exige_a_atual(): void
    {
        foreach (['funcionarios', 'users'] as $rota) {
            $this->putJson("/api/{$rota}/{$this->gestor->id}", ['password' => 'outraSenha1', 'password_confirmation' => 'outraSenha1'])
                ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        }
    }

    public function test_pessoa_cadastrada_por_outra_troca_a_senha_no_primeiro_acesso(): void
    {
        foreach (['funcionario', 'gestor'] as $papel) {
            $dados = $this->dadosFuncionario(['role' => $papel]);
            $this->postJson('/api/funcionarios', $dados)->assertCreated();

            $this->assertTrue(User::where('email', $dados['email'])->first()->must_change_password);
        }
    }
}
