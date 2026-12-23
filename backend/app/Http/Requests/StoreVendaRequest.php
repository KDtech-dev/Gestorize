<?php

namespace App\Http\Requests;

use App\Rules\BelongsToCurrentOrganization;
use Closure;

use App\Http\Requests\Concerns\ValidaItens;
use Illuminate\Foundation\Http\FormRequest;

class StoreVendaRequest extends FormRequest
{
    use ValidaItens;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.produto_id' => ['required', 'uuid', 'distinct', new BelongsToCurrentOrganization('produtos')],
            'itens.*.quantidade' => ['required', ...$this->regrasDeQuantidade()],
            'idempotency_key' => ['sometimes', 'nullable', 'uuid'],
            'cliente_id' => ['nullable', 'uuid', new BelongsToCurrentOrganization('clientes')],
            'orcamento_id' => ['nullable', 'uuid', new BelongsToCurrentOrganization('orcamentos')],
            'forma_pagamento' => ['nullable', 'in:pix,dinheiro,debito,credito'],
            'desconto' => ['sometimes', 'numeric', 'min:0', function (string $attribute, mixed $value, Closure $fail): void {
                if ((float) $value > 0 && $this->user()?->can('vendas.desconto') !== true) {
                    $fail('Você não tem permissão para aplicar desconto.');
                }
            }],
        ];
    }
}
