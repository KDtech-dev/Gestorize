<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AprovarOrcamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = $this->user();

        return $usuario?->can('orcamentos.aprovar') === true;
    }

    public function rules(): array
    {
        return [];
    }
}
