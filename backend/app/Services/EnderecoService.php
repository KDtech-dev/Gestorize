<?php

namespace App\Services;

use App\Models\Endereco;
use Illuminate\Support\Arr;

class EnderecoService
{
    private const CAMPOS = ['cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'estado'];

    public function salvar(?Endereco $endereco, ?array $dados): ?Endereco
    {
        $campos = collect(Arr::only($dados ?? [], self::CAMPOS))
            ->map(fn ($valor, $campo) => $campo === 'complemento' ? $valor : (string) $valor)
            ->all();

        if ($endereco) {
            $endereco->update($campos);

            return $endereco;
        }

        if (collect($campos)->every(fn ($valor) => blank($valor))) {
            return null;
        }

        return Endereco::create([
            ...array_fill_keys(self::CAMPOS, ''),
            'complemento' => null,
            ...$campos,
        ]);
    }
}
