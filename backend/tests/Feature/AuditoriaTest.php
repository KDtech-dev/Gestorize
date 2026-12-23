<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class AuditoriaTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
        Auditoria::query()->delete();
    }

    public function test_mudanca_de_preco_guarda_autor_e_valores(): void
    {
        $produto = $this->produto(['preco_venda' => 12]);

        $this->putJson("/api/produtos/{$produto->id}", ['preco_venda' => 15])->assertOk();

        $registro = $this->getJson("/api/auditoria?entidade=produtos&entidade_id={$produto->id}")->assertOk()
            ->assertJsonCount(1, 'data')->json('data.0');
        $this->assertSame(['alteracao', 'Produto', $this->gestor->name, $this->gestor->id], [$registro['acao'], $registro['entidade_nome'], $registro['usuario'], $registro['usuario_id']]);
        $this->assertEquals([12, 15], [$registro['antes']['preco_venda'], $registro['depois']['preco_venda']]);
        $this->assertNotNull($registro['created_at']);
    }

    public function test_exclusao_guarda_o_que_foi_apagado(): void
    {
        $this->gestor->givePermissionTo('clientes.excluir');
        $this->entrar($this->gestor);
        $cliente = $this->cliente();

        $this->deleteJson("/api/clientes/{$cliente->id}")->assertOk();

        $registro = Auditoria::where('entidade', 'clientes')->where('acao', 'exclusao')->sole();
        $this->assertSame('Cliente', $registro->antes['nome']);
        $this->assertSame($this->gestor->id, $registro->usuario_id);
    }

    public function test_mudanca_de_papel_e_permissao_e_registrada(): void
    {
        $this->putJson("/api/acessos/users/{$this->funcionario->id}/permissoes", ['permissions' => ['clientes.editar']])->assertOk();
        $this->putJson("/api/funcionarios/{$this->funcionario->id}", ['role' => 'gestor'])->assertOk();

        $registros = Auditoria::where('acao', 'acesso')->where('entidade_id', $this->funcionario->id)->get();
        $this->assertCount(2, $registros);
        $this->assertTrue($registros->contains(fn ($r) => $r->antes['permissoes'] === [] && $r->depois['permissoes'] === ['clientes.editar']));
        $this->assertTrue($registros->contains(fn ($r) => $r->antes['papel'] === 'funcionario' && $r->depois['papel'] === 'gestor'));
    }

    public function test_senhas_e_documentos_nao_aparecem(): void
    {
        $cpfAntigo = $this->funcionario->funcionario->cpf;
        $cpf = $this->cpf();
        $this->putJson("/api/funcionarios/{$this->funcionario->id}", ['cpf' => $cpf, 'password' => 'redefinida1', 'password_confirmation' => 'redefinida1'])->assertOk();
        $this->deleteJson("/api/funcionarios/{$this->funcionario->id}")->assertOk();

        $conteudo = Auditoria::all()->map(fn ($r) => json_encode([$r->antes, $r->depois]))->implode('');
        $this->assertStringContainsString('[protegido]', $conteudo);
        foreach ([$cpf, $cpfAntigo, 'redefinida1', '$2y$'] as $segredo) {
            $this->assertStringNotContainsString($segredo, $conteudo);
        }
    }

    public function test_gestor_que_se_exclui_fica_registrado_pelo_nome(): void
    {
        $segundo = $this->usuario('gestor');
        $this->entrar($segundo);

        $this->deleteJson("/api/funcionarios/{$segundo->id}")->assertOk();

        $this->assertSame($segundo->name, Auditoria::where('entidade', 'users')->where('entidade_id', $segundo->id)->sole()->usuario_nome);
    }

    public function test_consulta_exige_permissao_e_respeita_a_organizacao(): void
    {
        $produto = $this->produto();
        $this->putJson("/api/produtos/{$produto->id}", ['nome' => 'Outro'])->assertOk();

        $this->entrar($this->funcionario)->getJson('/api/auditoria')->assertForbidden();
        $this->entrar($this->usuario('gestor', Organization::create(['name' => 'Loja B'])));
        $this->getJson('/api/auditoria')->assertOk()->assertJsonCount(0, 'data');
    }
}
