<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Produto;
use App\Models\Venda;
use App\Models\Cliente;
use App\Models\Orcamento;
use App\Models\Funcionario;
use App\Support\Listagem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class VendaService
{
    private const VALOR_MAXIMO = 9999999999.99;

    public function __construct(private EstoqueService $estoque) {}

    public function listar(array $filtros = [], ?string $usuarioId = null)
    {
        $consulta = Venda::with(['usuario', 'cliente', 'itens', 'estornadaPor', 'estornadaAutorizadaPor'])
            ->when($usuarioId, fn ($query) => $query->where('usuario_id', $usuarioId))
            ->when($filtros['id'] ?? null, fn ($query, $id) => $query->whereKey($id))
            ->when($filtros['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filtros['forma_pagamento'] ?? null, fn ($query, $forma) => $query->where('forma_pagamento', $forma))
            ->when($filtros['inicio'] ?? null, fn ($query, $inicio) => $query->where('vendido_em', '>=', "{$inicio} 00:00:00"))
            ->when($filtros['fim'] ?? null, fn ($query, $fim) => $query->where('vendido_em', '<=', "{$fim} 23:59:59"))
            ->latest('vendido_em')
            ->orderByDesc('id');

        Listagem::buscar($consulta, $filtros['busca'] ?? null, ['id', 'cliente_nome', 'cliente.nome', 'usuario.name']);

        return Listagem::obter($consulta, $filtros);
    }

    public function criar(array $dados, string $usuarioId): Venda
    {
        $chave = $dados['idempotency_key'] ?? null;
        if (! $chave) {
            return $this->registrar($dados, $usuarioId);
        }

        $hash = $this->assinatura($dados, $usuarioId);
        $repetida = $this->vendaRepetida($chave, $hash);
        if ($repetida) {
            return $repetida;
        }

        try {
            return $this->registrar([...$dados, 'idempotency_hash' => $hash], $usuarioId);
        } catch (UniqueConstraintViolationException|ValidationException $erro) {
            return $this->vendaRepetida($chave, $hash) ?? throw $erro;
        }
    }

    private function vendaRepetida(string $chave, string $hash): ?Venda
    {
        $venda = Venda::with(['usuario', 'cliente', 'itens'])->where('idempotency_key', $chave)->first();

        if ($venda && $venda->idempotency_hash !== $hash) {
            throw new DomainException('Esta tentativa de venda já foi usada com outros dados. Confira o histórico e recomece a venda.', Response::HTTP_CONFLICT);
        }

        return $venda;
    }

    private function assinatura(array $dados, string $usuarioId): string
    {
        $itens = collect($dados['itens'])
            ->mapWithKeys(fn ($item) => [$item['produto_id'] => number_format((float) $item['quantidade'], 3, '.', '')])
            ->sortKeys()
            ->all();

        return hash('sha256', json_encode([
            $usuarioId,
            $itens,
            $dados['cliente_id'] ?? null,
            $dados['orcamento_id'] ?? null,
            $dados['forma_pagamento'] ?? null,
            number_format((float) ($dados['desconto'] ?? 0), 2, '.', ''),
        ]));
    }

    private function registrar(array $dados, string $usuarioId): Venda
    {
        return DB::transaction(function () use ($dados, $usuarioId) {
            $orcamento = null;
            $itensOrcamento = collect();
            if (!empty($dados['orcamento_id'])) {
                $orcamento = Orcamento::query()->with('itens')->lockForUpdate()->findOrFail($dados['orcamento_id']);

                if ($orcamento->status !== 'aprovado') {
                    throw ValidationException::withMessages(['orcamento_id' => ['Somente orçamentos aprovados podem gerar uma venda.']]);
                }
                if (Venda::query()->where('orcamento_id', $orcamento->id)->where('status', 'concluida')->exists()) {
                    throw ValidationException::withMessages(['orcamento_id' => ['Este orçamento já foi convertido em venda.']]);
                }

                $itensOrcamento = $orcamento->itens
                    ->groupBy('produto_id')
                    ->map(function ($itens) {
                        $quantidade = round((float) $itens->sum('quantidade'), 3);
                        $subtotal = (float) $itens->sum(fn ($item) => (float) $item->preco_unitario * $item->quantidade);

                        return [
                            'quantidade' => $quantidade,
                            'preco_unitario' => $quantidade > 0 ? round($subtotal / $quantidade, 2) : 0,
                        ];
                    });
                $itensSolicitados = collect($dados['itens'])
                    ->mapWithKeys(fn ($item) => [(string) $item['produto_id'] => round((float) $item['quantidade'], 3)])
                    ->sortKeys();
                $itensEsperados = $itensOrcamento
                    ->mapWithKeys(fn ($item, $produtoId) => [(string) $produtoId => $item['quantidade']])
                    ->sortKeys();

                if ($itensSolicitados->all() !== $itensEsperados->all()) {
                    throw ValidationException::withMessages(['itens' => ['Os produtos e quantidades devem corresponder ao orçamento selecionado.']]);
                }
                if (!empty($dados['cliente_id']) && $dados['cliente_id'] !== $orcamento->cliente_id) {
                    throw ValidationException::withMessages(['cliente_id' => ['O cliente deve ser o mesmo informado no orçamento.']]);
                }
            }

            $clienteId = $orcamento?->cliente_id ?? ($dados['cliente_id'] ?? null);
            $cliente = $clienteId
                ? Cliente::findOrFail($clienteId)
                : null;

            $venda = Venda::create([
                'usuario_id' => $usuarioId,
                'idempotency_key' => $dados['idempotency_key'] ?? null,
                'idempotency_hash' => $dados['idempotency_hash'] ?? null,
                'cliente_id' => $cliente?->id,
                'orcamento_id' => $orcamento?->id,
                'cliente_nome' => $cliente?->nome,
                'forma_pagamento' => $dados['forma_pagamento'] ?? null,
                'valor_total' => 0,
                'vendido_em' => now(),
            ]);
            $total = 0;

            $itensOrdenados = collect($dados['itens'])->sortBy('produto_id');

            foreach ($itensOrdenados as $item) {
                $produto = Produto::query()->lockForUpdate()->findOrFail($item['produto_id']);
                $quantidade = round((float) $item['quantidade'], 3);

                if ($produto->estoque < $quantidade) {
                    throw ValidationException::withMessages([
                        'itens' => ["Estoque insuficiente para {$produto->nome}. Disponível: {$produto->estoque}."],
                    ]);
                }

                $preco = $orcamento
                    ? (float) $itensOrcamento->get($produto->id)['preco_unitario']
                    : (float) $produto->preco_venda;
                $subtotal = round($preco * $quantidade, 2);
                if ($subtotal > self::VALOR_MAXIMO) {
                    throw ValidationException::withMessages(['itens' => ["O valor de {$produto->nome} ultrapassa o limite permitido."]]);
                }
                $venda->itens()->create([
                    'produto_id' => $produto->id,
                    'produto_nome' => $produto->nome,
                    'codigo_barras' => $produto->codigo_barras,
                    'quantidade' => $quantidade,
                    'preco_unitario' => $preco,
                    'subtotal' => $subtotal,
                ]);

                $this->estoque->movimentar($produto, 'venda', -$quantidade, venda: $venda);
                $total += $subtotal;
            }

            if ($total > self::VALOR_MAXIMO) {
                throw ValidationException::withMessages(['itens' => ['O total da venda ultrapassa o limite permitido.']]);
            }

            $desconto = round((float) ($dados['desconto'] ?? 0), 2);
            if ($desconto > $total) {
                throw ValidationException::withMessages(['desconto' => ['O desconto não pode ser maior que o subtotal da venda.']]);
            }
            $maximoPercentual = Auth::user()?->descontoMaximoPercentual() ?? 0;
            $descontoMaximo = round($total * $maximoPercentual / 100, 2);
            if ($desconto > $descontoMaximo) {
                $valor = number_format($descontoMaximo, 2, ',', '.');
                throw ValidationException::withMessages(['desconto' => ["Seu perfil permite desconto de até {$maximoPercentual}% (R$ {$valor} nesta venda)."]]);
            }

            $venda->update([
                'desconto' => $desconto,
                'valor_total' => round($total - $desconto, 2),
            ]);

            if ($orcamento) {
                $orcamento->forceFill(['status' => 'vendido'])->save();
            }

            return $venda->load(['usuario', 'cliente', 'itens']);
        });
    }

    public function estornar(string $id, string $solicitanteId, string $codigoAutorizador, string $senhaAutorizador): Venda
    {
        return DB::transaction(function () use ($id, $solicitanteId, $codigoAutorizador, $senhaAutorizador) {
            $venda = Venda::query()->with('itens')->lockForUpdate()->findOrFail($id);
            if (Auth::user()?->cannot('vendas.ver') && (string) $venda->usuario_id !== $solicitanteId) {
                abort(404);
            }
            if (($venda->status ?? 'concluida') !== 'concluida') {
                throw ValidationException::withMessages(['venda' => ['Somente vendas concluídas podem ser estornadas.']]);
            }

            $funcionarioAutorizador = Funcionario::query()
                ->with('user')
                ->where('codigo_cracha', strtoupper(trim($codigoAutorizador)))
                ->first();
            $autorizador = $funcionarioAutorizador?->user;
            if (
                ! $autorizador
                || ! $autorizador->hasRole('gestor')
                || ! $autorizador->can('vendas.estornar')
                || ! Hash::check($senhaAutorizador, $autorizador->password)
                || $autorizador->organization_id !== Auth::user()?->organization_id
            ) {
                throw ValidationException::withMessages([
                    'autorizador' => ['Crachá, senha ou permissão do gestor inválidos.'],
                ]);
            }

            $itens = $venda->itens->sortBy('produto_id')->values();
            $produtoIds = $itens->pluck('produto_id')->filter()->unique()->values();
            $produtos = Produto::withTrashed()->whereIn('id', $produtoIds)->orderByDesc('id')->lockForUpdate()->get()->keyBy('id');
            if ($itens->contains(fn ($item) => empty($item->produto_id)) || $produtos->count() !== $produtoIds->count()) {
                throw ValidationException::withMessages(['itens' => ['Não foi possível devolver todos os produtos ao estoque. Confira se os produtos da venda ainda existem.']]);
            }

            foreach ($itens as $item) {
                $this->estoque->movimentar($produtos->get($item->produto_id), 'estorno', $item->quantidade, venda: $venda);
            }

            if ($venda->orcamento_id) {
                $orcamento = Orcamento::query()->lockForUpdate()->find($venda->orcamento_id);
                if ($orcamento && $orcamento->status === 'vendido') {
                    $orcamento->forceFill(['status' => 'aprovado'])->save();
                }
            }

            $venda->forceFill([
                'status' => 'estornada',
                'estornada_em' => now(),
                'estornada_por' => $solicitanteId,
                'estornada_autorizada_por' => $autorizador->id,
                'estornada_autorizada_nome' => $autorizador->name,
            ])->save();

            return $venda->fresh(['usuario', 'cliente', 'itens', 'estornadaPor', 'estornadaAutorizadaPor']);
        });
    }
}
