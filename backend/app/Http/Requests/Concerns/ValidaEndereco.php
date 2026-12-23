<?php

namespace App\Http\Requests\Concerns;

trait ValidaEndereco
{
    protected function regrasEndereco(): array
    {
        return [
            'endereco' => ['sometimes', 'nullable', 'array'],
            'endereco.cep' => ['sometimes', 'nullable', 'string', 'size:8'],
            'endereco.logradouro' => ['sometimes', 'nullable', 'string', 'max:255'],
            'endereco.numero' => ['sometimes', 'nullable', 'string', 'max:20'],
            'endereco.complemento' => ['sometimes', 'nullable', 'string', 'max:100'],
            'endereco.bairro' => ['sometimes', 'nullable', 'string', 'max:100'],
            'endereco.cidade' => ['sometimes', 'nullable', 'string', 'max:100'],
            'endereco.estado' => ['sometimes', 'nullable', 'string', 'size:2'],
        ];
    }

    protected function normalizarEndereco(): void
    {
        $endereco = $this->input('endereco');

        if (is_array($endereco) && is_string($endereco['cep'] ?? null)) {
            $this->merge(['endereco' => [...$endereco, 'cep' => preg_replace('/\D/', '', $endereco['cep'])]]);
        }
    }
}
