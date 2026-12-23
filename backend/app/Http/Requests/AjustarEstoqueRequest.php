<?php

namespace App\Http\Requests;

use App\Models\Produto;
use App\Rules\QuantidadeDaUnidade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AjustarEstoqueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unidadeId = Produto::whereKey($this->route('id'))->value('unidade_medida_id');

        return [
            'tipo' => ['required', Rule::in(['entrada', 'saida', 'contagem'])],
            'quantidade' => [
                'required', 'numeric', $this->input('tipo') === 'contagem' ? 'min:0' : 'gt:0',
                'max:'.QuantidadeDaUnidade::MAXIMO, 'decimal:0,3', new QuantidadeDaUnidade($unidadeId),
            ],
            'motivo' => ['required', 'string', 'min:3', 'max:255'],
            'estoque_esperado' => ['required_if:tipo,contagem', 'numeric'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo.required' => 'Informe o tipo do ajuste.',
            'tipo.in' => 'O ajuste deve ser uma entrada, uma saída ou uma contagem.',
            'quantidade.required' => 'Informe a quantidade.',
            'quantidade.gt' => 'A quantidade deve ser maior que zero.',
            'quantidade.min' => 'A quantidade contada não pode ser negativa.',
            'quantidade.decimal' => 'A quantidade aceita até 3 casas decimais.',
            'motivo.required' => 'Informe o motivo do ajuste.',
            'motivo.min' => 'Descreva o motivo com pelo menos 3 caracteres.',
            'estoque_esperado.required_if' => 'Informe o estoque exibido quando a contagem foi feita.',
        ];
    }
}
