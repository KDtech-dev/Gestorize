<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use App\Models\Venda;
use App\Rules\QuantidadeDaUnidade;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class EstoqueService
{
    public function ajustar(string $produtoId, array $dados): Produto
    {
        return DB::transaction(function () use ($produtoId, $dados) {
            $produto = Produto::query()->lockForUpdate()->findOrFail($produtoId);
            $quantidade = round((float) $dados['quantidade'], 3);

            if ($dados['tipo'] === 'contagem' && round((float) $dados['estoque_esperado'], 3) !== $produto->estoque) {
                throw new DomainException(
                    "O estoque mudou para {$produto->estoque} desde que a tela foi aberta. Confira a contagem e tente novamente.",
                    Response::HTTP_CONFLICT
                );
            }

            $variacao = match ($dados['tipo']) {
                'entrada' => $quantidade,
                'saida' => -$quantidade,
                'contagem' => $quantidade - $produto->estoque,
            };
            $this->movimentar($produto, $dados['tipo'], $variacao, $dados['motivo']);

            return $produto;
        });
    }

    public function movimentar(Produto $produto, string $tipo, float $variacao, ?string $motivo = null, ?Venda $venda = null): void
    {
        $anterior = round((float) $produto->estoque, 3);
        $novo = round($anterior + $variacao, 3);

        if ($novo < 0) {
            throw ValidationException::withMessages([
                'quantidade' => ["Estoque insuficiente para {$produto->nome}. Disponível: {$anterior}."],
            ]);
        }
        if ($novo > QuantidadeDaUnidade::MAXIMO) {
            throw ValidationException::withMessages(['quantidade' => ['O estoque resultante ultrapassa o limite permitido.']]);
        }

        $produto->forceFill(['estoque' => $novo])->save();
        $this->registrar($produto, $tipo, $anterior, $novo, $motivo, $venda);
    }

    public function registrarCadastro(Produto $produto): void
    {
        if ($produto->estoque > 0) {
            $this->registrar($produto, 'cadastro', 0, $produto->estoque);
        }
    }

    public function historico(string $produtoId): LengthAwarePaginator
    {
        $produto = Produto::withTrashed()->findOrFail($produtoId);

        return MovimentacaoEstoque::query()
            ->where('produto_id', $produto->id)
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);
    }

    private function registrar(Produto $produto, string $tipo, float $anterior, float $novo, ?string $motivo = null, ?Venda $venda = null): void
    {
        MovimentacaoEstoque::create([
            'produto_id' => $produto->id,
            'venda_id' => $venda?->id,
            'usuario_id' => Auth::id(),
            'usuario_nome' => Auth::user()?->name,
            'tipo' => $tipo,
            'quantidade' => round($novo - $anterior, 3),
            'saldo_anterior' => $anterior,
            'saldo_novo' => $novo,
            'motivo' => $motivo,
        ]);
    }
}
