<?php

namespace Tests\Concerns;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Funcionario;
use App\Models\Orcamento;
use App\Models\Organization;
use App\Models\Produto;
use App\Models\UnidadeMedida;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Testing\TestResponse;

trait CriaCenario
{
    protected Organization $organizacao;
    protected User $gestor;
    protected User $funcionario;
    private int $sequencia = 0;

    protected function criarCenario(): void
    {
        $this->seed(RolesSeeder::class);
        $this->organizacao = Organization::create(['name' => 'Loja A']);
        $this->gestor = $this->usuario('gestor');
        $this->funcionario = $this->usuario('funcionario');
        $this->entrar($this->gestor);
    }

    protected function usuario(string $papel, ?Organization $organizacao = null, array $permissoes = []): User
    {
        $organizacao ??= $this->organizacao;
        $usuario = User::factory()->create(['organization_id' => $organizacao->id, 'password' => 'senhaInicial1']);
        $usuario->syncRoles([$papel]);
        if ($permissoes) {
            $usuario->givePermissionTo($permissoes);
        }
        Funcionario::withoutGlobalScopes()->create([
            'id' => $usuario->id,
            'organization_id' => $organizacao->id,
            'data_nascimento' => '1990-01-01',
            'cpf' => $this->cpf(),
        ]);

        return $usuario->fresh();
    }

    protected function entrar(User $usuario): static
    {
        app('auth')->forgetGuards();
        app('auth')->setDefaultDriver('web');

        return $this->actingAs($usuario->fresh(), 'sanctum');
    }

    protected function token(User $usuario, string $senha = 'senhaInicial1'): string
    {
        $this->sair();

        return $this->postJson('/api/login', ['email' => $usuario->email, 'password' => $senha])
            ->assertOk()->json('data.token');
    }

    protected function sair(): void
    {
        app('auth')->forgetGuards();
        app('auth')->setDefaultDriver('web');
    }

    protected function comToken(string $token, string $metodo, string $rota, array $dados = []): TestResponse
    {
        $this->sair();

        return $this->json($metodo, $rota, $dados, ['Authorization' => "Bearer {$token}"]);
    }

    protected function cpf(): string
    {
        $base = str_pad((string) (100000000 + ++$this->sequencia), 9, '0', STR_PAD_LEFT);
        foreach ([10, 11] as $peso) {
            $soma = 0;
            foreach (str_split($base) as $indice => $digito) {
                $soma += (int) $digito * ($peso - $indice);
            }
            $base .= ($soma * 10 % 11) % 10;
        }

        return $base;
    }

    protected function cnpj(): string
    {
        $base = str_pad((string) (11222333 + ++$this->sequencia), 8, '0', STR_PAD_LEFT).'0001';
        foreach ([[5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]] as $pesos) {
            $soma = 0;
            foreach ($pesos as $indice => $peso) {
                $soma += (int) $base[$indice] * $peso;
            }
            $resto = $soma % 11;
            $base .= $resto < 2 ? 0 : 11 - $resto;
        }

        return $base;
    }

    protected function endereco(array $extra = []): array
    {
        return [
            'cep' => '39400000', 'logradouro' => 'Rua A', 'numero' => '10', 'complemento' => null,
            'bairro' => 'Centro', 'cidade' => 'Montes Claros', 'estado' => 'MG', ...$extra,
        ];
    }

    protected function dadosPj(array $extra = []): array
    {
        return [
            'nome' => 'Empresa', 'tipo' => 'pj',
            'pj' => [
                'cnpj' => $this->cnpj(), 'razao_social' => 'Empresa Ltda',
                'nome_responsavel' => 'Responsável', 'cpf_responsavel' => $this->cpf(),
            ],
            ...$extra,
        ];
    }

    protected function dadosPf(array $extra = []): array
    {
        return [
            'nome' => 'Pessoa', 'tipo' => 'pf',
            'pf' => ['cpf' => $this->cpf(), 'rg' => '12345678', 'data_nascimento' => '1990-01-01'],
            ...$extra,
        ];
    }

    protected function dadosFornecedor(array $extra = []): array
    {
        $cnpj = $this->cnpj();

        return ['nome' => 'Fornecedor', 'telefone' => '38999999999', 'cnpj' => $cnpj, 'email' => "f{$cnpj}@example.com", ...$extra];
    }

    protected function dadosFuncionario(array $extra = []): array
    {
        return [
            'name' => 'Pessoa Nova', 'email' => 'novo'.(++$this->sequencia).'@example.com',
            'password' => 'senhaForte1', 'password_confirmation' => 'senhaForte1',
            'role' => 'funcionario', 'cpf' => $this->cpf(), 'data_nascimento' => '1990-01-01', ...$extra,
        ];
    }

    protected function dadosProduto(array $extra = []): array
    {
        return [
            'nome' => 'Produto', 'preco_custo' => 10, 'porcentagem_lucro' => 20, 'preco_venda' => 12,
            'data_entrada' => now()->toDateString(), 'estoque' => 50,
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Geral'])->id,
            'unidade_medida_id' => $this->unidade()->id,
            ...$extra,
        ];
    }

    protected function unidade(string $sigla = 'UN', string $nome = 'Unidade'): UnidadeMedida
    {
        return UnidadeMedida::firstOrCreate(['sigla' => $sigla], ['nome' => $nome, 'permite_fracao' => in_array($sigla, ['KG', 'L'], true)]);
    }

    protected function produto(array $extra = []): Produto
    {
        return Produto::create([...$this->dadosProduto(), 'organization_id' => $this->organizacao->id, ...$extra]);
    }

    protected function cliente(): Cliente
    {
        return Cliente::create(['nome' => 'Cliente', 'tipo' => 'pf', 'organization_id' => $this->organizacao->id]);
    }

    protected function orcamento(Cliente $cliente, Produto $produto, float $quantidade = 1, bool $aprovar = false): Orcamento
    {
        $id = $this->postJson('/api/orcamentos', [
            'titulo' => 'Orçamento', 'cliente_id' => $cliente->id,
            'itens' => [['produto_id' => $produto->id, 'quantidade' => $quantidade]],
        ])->assertCreated()->json('data.id');
        if ($aprovar) {
            $this->patchJson("/api/orcamentos/{$id}/aprovar")->assertOk();
        }

        return Orcamento::findOrFail($id);
    }

    protected function vender(Produto $produto, float $quantidade = 1, array $extra = []): TestResponse
    {
        return $this->postJson('/api/vendas', [
            'itens' => [['produto_id' => $produto->id, 'quantidade' => $quantidade]], ...$extra,
        ]);
    }

    protected function estornar(string $vendaId): TestResponse
    {
        return $this->postJson("/api/vendas/{$vendaId}/estornar", [
            'codigo_autorizador' => $this->gestor->funcionario->codigo_cracha,
            'senha_autorizador' => 'senhaInicial1',
        ]);
    }
}
