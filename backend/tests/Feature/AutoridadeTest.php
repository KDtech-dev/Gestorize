<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class AutoridadeTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    private User $operador;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
        $this->operador = $this->usuario('funcionario', null, ['users.ver', 'users.criar', 'users.editar', 'users.excluir']);
    }

    public static function rotas(): array
    {
        return ['funcionarios' => ['funcionarios'], 'users' => ['users']];
    }

    #[DataProvider('rotas')]
    public function test_operador_nao_se_promove(string $rota): void
    {
        $this->entrar($this->operador);

        $this->putJson("/api/{$rota}/{$this->operador->id}", ['role' => 'gestor'])->assertForbidden();
        $this->putJson("/api/{$rota}/{$this->operador->id}", ['permissions' => ['acessos.gerenciar']])->assertForbidden();

        $this->assertSame(['funcionario'], $this->operador->fresh()->getRoleNames()->all());
        $this->assertFalse($this->operador->fresh()->can('acessos.gerenciar'));
    }

    #[DataProvider('rotas')]
    public function test_operador_nao_altera_nem_exclui_o_gestor(string $rota): void
    {
        $this->entrar($this->operador);
        $alvo = "/api/{$rota}/{$this->gestor->id}";

        $this->putJson($alvo, ['password' => 'invadida123', 'password_confirmation' => 'invadida123'])->assertForbidden();
        $this->putJson($alvo, ['email' => 'invasor@example.com'])->assertForbidden();
        $this->putJson($alvo, ['role' => 'funcionario'])->assertForbidden();
        $this->deleteJson($alvo)->assertForbidden();

        $gestor = $this->gestor->fresh();
        $this->assertTrue(Hash::check('senhaInicial1', $gestor->password));
        $this->assertSame($this->gestor->email, $gestor->email);
        $this->assertTrue($gestor->hasRole('gestor'));
    }

    public function test_operador_nao_troca_a_foto_do_gestor(): void
    {
        Storage::fake('public');
        $this->entrar($this->operador);

        $this->postJson("/api/funcionarios/{$this->gestor->id}/avatar", ['avatar' => UploadedFile::fake()->image('a.png')])->assertForbidden();
        $this->deleteJson("/api/funcionarios/{$this->gestor->id}/avatar")->assertForbidden();
    }

    #[DataProvider('rotas')]
    public function test_operador_nao_cria_gestor(string $rota): void
    {
        $this->entrar($this->operador);
        $dados = $this->dadosFuncionario(['role' => 'gestor']);

        $this->postJson("/api/{$rota}", [...$dados, 'funcionario' => ['cpf' => $this->cpf(), 'data_nascimento' => '1990-01-01'], 'endereco' => $this->endereco(['cep' => '39400-000'])])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => $dados['email']]);
    }

    public function test_operador_nao_toma_conta_de_colega_com_mais_permissoes(): void
    {
        $colega = $this->usuario('funcionario', null, ['acessos.gerenciar']);
        $this->entrar($this->operador);

        $this->putJson("/api/funcionarios/{$colega->id}", ['password' => 'invadida123', 'password_confirmation' => 'invadida123'])
            ->assertForbidden();
    }

    public function test_operador_edita_colega_comum_reenviando_o_papel_atual(): void
    {
        $this->entrar($this->operador);

        $this->putJson("/api/funcionarios/{$this->funcionario->id}", ['name' => 'Nome Novo', 'role' => 'funcionario'])
            ->assertOk()->assertJsonPath('data.nome', 'Nome Novo');
        $this->postJson('/api/funcionarios', $this->dadosFuncionario())->assertCreated();
        $this->putJson("/api/funcionarios/{$this->funcionario->id}", ['role' => 'gestor'])->assertForbidden();
    }

    public function test_funcionario_que_gerencia_acessos_nao_cria_nem_altera_gestores(): void
    {
        $this->operador->givePermissionTo('acessos.gerenciar');
        $this->entrar($this->operador);

        $this->putJson("/api/funcionarios/{$this->funcionario->id}", ['role' => 'gestor'])->assertForbidden();
        $this->putJson("/api/funcionarios/{$this->gestor->id}", ['name' => 'X'])->assertForbidden();
        $this->putJson("/api/acessos/users/{$this->gestor->id}/permissoes", ['permissions' => []])->assertForbidden();
    }

    public function test_gestor_promove_e_rebaixa_outra_pessoa(): void
    {
        $this->putJson("/api/funcionarios/{$this->funcionario->id}", ['role' => 'gestor'])->assertOk()->assertJsonPath('data.role', 'gestor');
        $this->putJson("/api/funcionarios/{$this->funcionario->id}", ['role' => 'funcionario'])->assertOk()->assertJsonPath('data.role', 'funcionario');
    }

    public function test_gestor_nao_concede_permissao_que_nao_possui(): void
    {
        $this->assertFalse($this->gestor->can('clientes.excluir'));

        foreach ([$this->gestor, $this->funcionario] as $alvo) {
            $this->putJson("/api/acessos/users/{$alvo->id}/permissoes", ['permissions' => ['clientes.excluir']])->assertForbidden();
            $this->putJson("/api/funcionarios/{$alvo->id}", ['permissions' => ['clientes.excluir']])->assertForbidden();
            $this->assertFalse($alvo->fresh()->can('clientes.excluir'));
        }
    }

    public function test_gestor_concede_permissao_que_possui_e_preserva_as_que_a_pessoa_ja_tem(): void
    {
        $this->funcionario->givePermissionTo('clientes.excluir');

        $this->putJson("/api/acessos/users/{$this->funcionario->id}/permissoes", ['permissions' => ['clientes.excluir', 'clientes.editar']])->assertOk();

        $this->assertTrue($this->funcionario->fresh()->can('clientes.excluir'));
        $this->assertTrue($this->funcionario->fresh()->can('clientes.editar'));

        $this->putJson("/api/acessos/users/{$this->funcionario->id}/permissoes", ['permissions' => []])->assertOk();
        $this->assertFalse($this->funcionario->fresh()->can('clientes.excluir'));
    }

    #[DataProvider('rotas')]
    public function test_ultimo_gestor_nao_se_exclui_nem_se_rebaixa(string $rota): void
    {
        $this->deleteJson("/api/{$rota}/{$this->gestor->id}")->assertUnprocessable();
        $this->putJson("/api/{$rota}/{$this->gestor->id}", ['role' => 'funcionario'])->assertForbidden();

        $this->assertTrue($this->gestor->fresh()->hasRole('gestor'));
    }

    public function test_gestor_de_outra_organizacao_nao_conta_como_substituto(): void
    {
        $outra = \App\Models\Organization::create(['name' => 'Loja B']);
        $this->usuario('gestor', $outra);

        $this->deleteJson("/api/funcionarios/{$this->gestor->id}")->assertUnprocessable();
    }

    public function test_um_gestor_exclui_o_outro_mas_nao_o_ultimo(): void
    {
        $segundo = $this->usuario('gestor');

        $this->deleteJson("/api/funcionarios/{$segundo->id}")->assertOk();
        $this->deleteJson("/api/funcionarios/{$this->gestor->id}")->assertUnprocessable();
    }

    public function test_rebaixado_perde_a_permissao_de_estorno(): void
    {
        $segundo = $this->usuario('gestor');
        $segundo->givePermissionTo('vendas.estornar');

        $this->putJson("/api/funcionarios/{$segundo->id}", ['role' => 'funcionario'])->assertOk();

        $this->assertFalse($segundo->fresh()->can('vendas.estornar'));
    }
}
