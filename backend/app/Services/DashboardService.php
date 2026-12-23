<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Orcamento;
use App\Models\Produto;
use App\Models\User;
use App\Models\Venda;

class DashboardService
{
    public function resumo(User $usuario): array
    {
        $clientes = $usuario->can('clientes.ver')
            ? Cliente::query()->selectRaw('tipo, count(*) as total')->groupBy('tipo')->pluck('total', 'tipo')
            : null;
        $orcamentos = $usuario->can('orcamentos.ver')
            ? Orcamento::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')
            : null;
        $podeVerProdutos = $usuario->can('produtos.ver');

        return [
            'clientes' => $clientes ? (int) $clientes->sum() : null,
            'clientes_pf' => $clientes ? (int) $clientes->get('pf', 0) : null,
            'clientes_pj' => $clientes ? (int) $clientes->get('pj', 0) : null,
            'orcamentos' => $orcamentos ? (int) $orcamentos->sum() : null,
            'orcamentos_aprovados' => $orcamentos ? (int) $orcamentos->get('aprovado', 0) : null,
            'orcamentos_pendentes' => $orcamentos ? (int) $orcamentos->get('pendente', 0) : null,
            'orcamentos_vendidos' => $orcamentos ? (int) $orcamentos->get('vendido', 0) : null,
            'produtos' => $podeVerProdutos ? Produto::query()->count() : null,
            'produtos_em_estoque' => $podeVerProdutos ? Produto::query()->where('estoque', '>', 0)->count() : null,
            'vendas_hoje' => $this->vendasDeHoje($usuario),
        ];
    }

    private function vendasDeHoje(User $usuario): array
    {
        $operadores = Venda::query()
            ->leftJoin('users', 'users.id', '=', 'vendas.usuario_id')
            ->when(! $usuario->can('vendas.ver'), fn ($query) => $query->where('vendas.usuario_id', $usuario->id))
            ->where('vendas.status', 'concluida')
            ->where('vendas.vendido_em', '>=', now()->startOfDay())
            ->groupBy('vendas.usuario_id', 'users.name')
            ->selectRaw('users.name as nome, count(*) as quantidade, sum(vendas.valor_total) as faturamento')
            ->orderByDesc('faturamento')
            ->toBase()
            ->get()
            ->map(fn ($linha) => [
                'nome' => $linha->nome,
                'quantidade' => (int) $linha->quantidade,
                'faturamento' => round((float) $linha->faturamento, 2),
            ]);

        return [
            'quantidade' => $operadores->sum('quantidade'),
            'faturamento' => round($operadores->sum('faturamento'), 2),
            'operadores' => $operadores->all(),
        ];
    }
}
