<?php

namespace Tests\Feature;

use App\Models\Fornecedor;
use App\Rules\Documento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class DocumentosEMensagensTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    public static function documentos(): array
    {
        return [
            ['cpf', '52998224725', true], ['cpf', '11111111112', false], ['cpf', '11111111111', false], ['cpf', '5299822472', false],
            ['cnpj', '11222333000181', true], ['cnpj', '11222333000182', false], ['cnpj', '00000000000000', false],
            ['cnpj', '12ABC34501DE35', true], ['cnpj', '12ABC34501DE36', false],
        ];
    }

    #[DataProvider('documentos')]
    public function test_digitos_verificadores(string $tipo, string $documento, bool $valido): void
    {
        $this->assertSame($valido, $tipo === 'cpf' ? Documento::cpfValido($documento) : Documento::cnpjValido($documento));
    }

    public function test_cadastros_recusam_documento_invalido(): void
    {
        $pf = $this->dadosPf();
        $pf['pf']['cpf'] = '11111111112';
        $pj = $this->dadosPj();
        $pj['pj']['cnpj'] = '11222333000182';

        $this->postJson('/api/clientes', $pf)->assertJsonValidationErrors(['pf.cpf' => 'Informe um CPF válido.']);
        $this->postJson('/api/clientes', $pj)->assertJsonValidationErrors(['pj.cnpj' => 'Informe um CNPJ válido.']);
        $this->postJson('/api/fornecedores', $this->dadosFornecedor(['cnpj' => '11222333000182']))->assertJsonValidationErrors('cnpj');
        $this->postJson('/api/funcionarios', $this->dadosFuncionario(['cpf' => '11111111112']))->assertJsonValidationErrors('cpf');
    }

    public function test_cadastro_antigo_com_documento_invalido_continua_editavel(): void
    {
        $fornecedor = Fornecedor::create(['nome' => 'Antigo', 'cnpj' => '11.222.333/0001-82', 'telefone' => '1', 'organization_id' => $this->organizacao->id]);

        $this->putJson("/api/fornecedores/{$fornecedor->id}", ['nome' => 'Novo', 'cnpj' => '11222333000182'])->assertOk();
        $this->putJson("/api/fornecedores/{$fornecedor->id}", ['cnpj' => '11222333000183'])->assertJsonValidationErrors('cnpj');
    }

    public function test_documento_repetido_e_achado_mesmo_formatado(): void
    {
        Fornecedor::create(['nome' => 'Antigo', 'cnpj' => '11.222.333/0001-81', 'telefone' => '1', 'organization_id' => $this->organizacao->id]);

        $this->postJson('/api/fornecedores', $this->dadosFornecedor(['cnpj' => '11222333000181']))
            ->assertJsonValidationErrors(['cnpj' => 'Este CNPJ já está cadastrado.']);
        $pf = $this->dadosPf();
        $this->postJson('/api/clientes', $pf)->assertCreated();
        $this->postJson('/api/clientes', $pf)->assertJsonValidationErrors(['pf.cpf' => 'Este CPF já está cadastrado.']);
    }

    public function test_mensagens_padrao_saem_em_portugues(): void
    {
        $this->postJson('/api/users', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'O campo e-mail é obrigatório.', 'password' => 'O campo senha é obrigatório.']);
    }

    public function test_custo_e_margem_so_aparecem_para_quem_edita_produtos(): void
    {
        $produto = $this->produto();
        $this->orcamento($this->cliente(), $produto);
        $this->assertEquals(10, $this->getJson("/api/produtos/{$produto->id}")->json('data.preco_custo'));

        $this->entrar($this->funcionario);
        foreach (["/api/produtos/{$produto->id}", '/api/produtos', "/api/produtos/codigo/{$produto->codigo_barras}", '/api/orcamentos'] as $rota) {
            $conteudo = $this->getJson($rota)->assertOk()->getContent();
            $this->assertStringContainsString('preco_venda', $conteudo, $rota);
            $this->assertStringNotContainsString('preco_custo', $conteudo, $rota);
            $this->assertStringNotContainsString('porcentagem_lucro', $conteudo, $rota);
        }
    }

    public function test_ajuda_envia_ao_destinatario_configurado(): void
    {
        config(['mail.suporte' => 'suporte@example.com']);

        $this->postJson('/api/ajuda/contato', ['mensagem' => 'Preciso de ajuda aqui'])->assertOk();

        $mensagem = app('mailer')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('suporte@example.com', $mensagem->getTo()[0]->getAddress());
        $this->assertSame($this->gestor->email, $mensagem->getReplyTo()[0]->getAddress());
    }

    public function test_ajuda_avisa_quando_nao_consegue_enviar(): void
    {
        config(['mail.suporte' => null]);
        $this->postJson('/api/ajuda/contato', ['mensagem' => 'Preciso de ajuda aqui'])->assertServiceUnavailable();

        config(['mail.suporte' => 'suporte@example.com']);
        $this->app['env'] = 'production';
        $this->postJson('/api/ajuda/contato', ['mensagem' => 'Preciso de ajuda aqui'])->assertServiceUnavailable();
        $this->app['env'] = 'testing';

        Mail::shouldReceive('raw')->andThrow(new TransportException('smtp.interno recusou'));
        $resposta = $this->postJson('/api/ajuda/contato', ['mensagem' => 'Preciso de ajuda aqui'])->assertStatus(502);
        $this->assertStringNotContainsString('smtp.interno', $resposta->getContent());
    }
}
