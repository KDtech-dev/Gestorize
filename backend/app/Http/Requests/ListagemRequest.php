<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListagemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'por_pagina' => ['integer', 'min:1', 'max:100'],
            'busca' => ['nullable', 'string', 'max:100'],
            'id' => ['uuid'],
            'tipo' => ['in:pf,pj'],
            'status' => ['string', 'max:20'],
            'vendavel' => ['boolean'],
            'categoria_id' => ['string', 'max:36'],
            'estoque' => ['in:com,sem'],
            'validade' => ['in:vencidos,em_dia,sem_validade'],
            'forma_pagamento' => ['in:pix,dinheiro,debito,credito'],
            'inicio' => ['date_format:Y-m-d'],
            'fim' => ['date_format:Y-m-d'],
        ];
    }

    public function filtros(): array
    {
        return array_filter($this->validated(), fn ($valor) => $valor !== null && $valor !== '');
    }
}
