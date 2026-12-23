<?php

namespace App\Http\Requests\Concerns;

use App\Models\Produto;
use App\Rules\QuantidadeDaUnidade;
use Illuminate\Validation\Validator;

trait ValidaItens
{
    protected function regrasDeQuantidade(): array
    {
        return ['numeric', 'gt:0', 'max:'.QuantidadeDaUnidade::MAXIMO, 'decimal:0,3'];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $itens = $this->input('itens', []);
            $produtos = Produto::with('unidadeMedida')
                ->findMany(array_column($itens, 'produto_id'))
                ->keyBy('id');

            foreach ($itens as $indice => $item) {
                $produto = $produtos->get($item['produto_id']);
                if ($produto && ! QuantidadeDaUnidade::aceita($produto->unidadeMedida, $item['quantidade'])) {
                    $validator->errors()->add(
                        "itens.{$indice}.quantidade",
                        "{$produto->nome} é vendido por {$produto->unidadeMedida->nome} e só aceita quantidade inteira."
                    );
                }
            }
        });
    }
}
