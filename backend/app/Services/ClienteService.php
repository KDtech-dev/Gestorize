<?php

namespace App\Services;

use App\Models\Cliente;
use App\Support\Listagem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClienteService
{
    public function __construct(
        private ClienteImagemService $clienteImagemService,
        private EnderecoService $enderecos,
    ) {}

    public function listar(array $filtros = [])
    {
        $consulta = Cliente::with(['endereco', 'dadosPf', 'dadosPj'])
            ->when($filtros['tipo'] ?? null, fn ($query, $tipo) => $query->where('tipo', $tipo))
            ->orderBy('nome')
            ->orderBy('id');

        Listagem::buscar(
            $consulta,
            $filtros['busca'] ?? null,
            ['nome', 'email', 'telefone', 'dadosPj.razao_social', 'dadosPj.nome_fantasia'],
            ['telefone', 'dadosPf.cpf', 'dadosPf.rg', 'dadosPj.cnpj'],
        );

        return Listagem::obter($consulta, $filtros);
    }

    public function criar(array $dados): Cliente
    {
        return DB::transaction(function () use ($dados) {

            $avatar = $dados['avatar'] ?? null;

            unset($dados['avatar']);

            $endereco = $this->enderecos->salvar(null, $dados['endereco'] ?? null);

            $cliente = Cliente::create([
                'nome'        => $dados['nome'],
                'tipo'        => $dados['tipo'],
                'email'       => $dados['email'] ?? null,
                'telefone'    => $dados['telefone'] ?? null,
                'endereco_id' => $endereco?->id,
            ]);

            $dados['tipo'] === 'pf'
                ? $cliente->dadosPf()->create($dados['pf'])
                : $cliente->dadosPj()->create($dados['pj']);

            if ($avatar instanceof UploadedFile) {
                $this->clienteImagemService->salvar(
                    $cliente->id,
                    $avatar
                );
            }

            return $cliente->load([
                'endereco',
                'dadosPf',
                'dadosPj',
            ]);
        });
    }

    public function buscar(string $id): Cliente
    {
        return Cliente::with([
            'endereco',
            'dadosPf',
            'dadosPj',
            'orcamentos' => fn ($query) => $query->latest('data_orcamento')->latest(),
        ])->findOrFail($id);
    }

    public function atualizar(string $id, array $dados): Cliente
    {
        return DB::transaction(function () use ($id, $dados) {
            $cliente = Cliente::findOrFail($id);

            $cliente->update(
                collect($dados)
                    ->only(['nome', 'email', 'telefone'])
                    ->all()
            );

            if (is_array($dados['endereco'] ?? null)) {
                $endereco = $this->enderecos->salvar($cliente->endereco, $dados['endereco']);
                $cliente->update(['endereco_id' => $endereco?->id]);
            }

            if ($cliente->tipo === 'pf' && isset($dados['pf'])) {
                $cliente->dadosPf()->updateOrCreate(
                    ['cliente_id' => $cliente->id],
                    $dados['pf']
                );
            }

            if ($cliente->tipo === 'pj' && isset($dados['pj'])) {
                $cliente->dadosPj()->updateOrCreate(
                    ['cliente_id' => $cliente->id],
                    $dados['pj']
                );
            }

            return $cliente->fresh([
                'endereco',
                'dadosPf',
                'dadosPj',
            ]);
        });
    }

    public function deletar(string $id): array
    {
        DB::transaction(function () use ($id) {
            $cliente = Cliente::query()->lockForUpdate()->findOrFail($id);
            $orcamentos = $cliente->orcamentos()->count();
            $vendas = $cliente->vendas()->count();

            if ($orcamentos + $vendas > 0) {
                throw ValidationException::withMessages([
                    'cliente' => ["Este cliente possui histórico ({$orcamentos} orçamento(s) e {$vendas} venda(s)) e não pode ser excluído."],
                ]);
            }

            $cliente->delete();
        });

        return [
            'message' => 'Cliente removido',
        ];
    }
}
