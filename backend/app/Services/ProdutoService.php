<?php

namespace App\Services;

use App\Models\Produto;
use App\Support\Listagem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProdutoService
{
    public function __construct(private EstoqueService $estoque) {}

    public function listar(array $filtros = [])
    {
        $hoje = now()->toDateString();
        $consulta = Produto::with(['categoria', 'fornecedor', 'unidadeMedida', 'imagens', 'imagemPrincipal', 'codigosBarras'])
            ->when($filtros['categoria_id'] ?? null, fn ($query, $categoria) => $categoria === 'sem_categoria'
                ? $query->whereNull('categoria_id')
                : $query->where('categoria_id', $categoria))
            ->when($filtros['estoque'] ?? null, fn ($query, $estoque) => $query->where('estoque', $estoque === 'com' ? '>' : '<=', 0))
            ->when($filtros['validade'] ?? null, fn ($query, $validade) => match ($validade) {
                'sem_validade' => $query->whereNull('validade'),
                'vencidos' => $query->whereDate('validade', '<', $hoje),
                default => $query->whereDate('validade', '>=', $hoje),
            })
            ->latest()
            ->orderByDesc('id');

        Listagem::buscar(
            $consulta,
            $filtros['busca'] ?? null,
            ['nome', 'descricao', 'codigo_barras', 'codigosBarras.codigo', 'categoria.nome', 'fornecedor.nome'],
        );

        return Listagem::obter($consulta, $filtros);
    }

    public function buscar(string $id): Produto
    {
        return Produto::with([
            'categoria',
            'fornecedor',
            'unidadeMedida',
            'imagens',
            'codigosBarras',
        ])->findOrFail($id);
    }

    public function criar(array $dados): Produto
    {
        return DB::transaction(function () use ($dados) {
            $codigosBarras = $dados['codigos_barras'] ?? null;
            unset($dados['codigos_barras']);
            $produto = Produto::create($dados);
            $this->estoque->registrarCadastro($produto);
            if ($codigosBarras !== null) $this->sincronizarCodigosBarras($produto, $codigosBarras);

            return $produto->load([
                'categoria',
                'fornecedor',
                'unidadeMedida',
                'imagens',
                'codigosBarras',
            ]);
        });
    }

    public function atualizar(
        Produto $produto,
        array $dados
    ): Produto {
        return DB::transaction(function () use ($produto, $dados) {
            $codigosBarras = $dados['codigos_barras'] ?? null;
            unset($dados['codigos_barras'], $dados['estoque']);
            $produto->update($dados);
            if ($codigosBarras !== null) $this->sincronizarCodigosBarras($produto, $codigosBarras);

            return $produto->fresh([
                'categoria',
                'fornecedor',
                'unidadeMedida',
                'imagens',
                'codigosBarras',
            ]);
        });
    }

    private function sincronizarCodigosBarras(Produto $produto, array $codigos): void
    {
        $codigos = collect($codigos)
            ->map(fn ($codigo) => trim((string) $codigo))
            ->filter(fn ($codigo) => $codigo !== '' && $codigo !== $produto->codigo_barras)
            ->unique()
            ->values();

        $produto->codigosBarras()->whereNotIn('codigo', $codigos->all())->delete();
        foreach ($codigos as $codigo) {
            $produto->codigosBarras()->firstOrCreate(
                ['codigo' => $codigo],
                ['tipo' => 'fabricante']
            );
        }
    }

    public function excluir(Produto $produto): void
    {
        $caminhos = DB::transaction(function () use ($produto) {
            $produto = Produto::query()->lockForUpdate()->findOrFail($produto->id);
            $orcamentosAbertos = $produto->orcamentos()->whereIn('status', ['pendente', 'aprovado'])->count();

            if ($orcamentosAbertos > 0) {
                throw ValidationException::withMessages([
                    'produto' => ["Este produto está em {$orcamentosAbertos} orçamento(s) em aberto. Remova-o desses orçamentos antes de excluí-lo."],
                ]);
            }

            if ($produto->orcamentoItens()->exists() || $produto->vendaItens()->exists()) {
                $produto->codigosBarras()->delete();
                $produto->delete();

                return [];
            }

            $caminhos = $produto->imagens->pluck('caminho')->filter()->all();
            $produto->forceDelete();

            return $caminhos;
        });

        Storage::disk('public')->delete($caminhos);
    }
}
