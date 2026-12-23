<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class Listagem
{
    public static function obter(Builder $consulta, array $filtros): Collection|LengthAwarePaginator
    {
        return isset($filtros['por_pagina'])
            ? $consulta->paginate((int) $filtros['por_pagina'])
            : $consulta->get();
    }

    public static function buscar(Builder $consulta, ?string $busca, array $colunas, array $documentos = []): Builder
    {
        $busca = trim((string) $busca);
        if ($busca === '') {
            return $consulta;
        }

        $documento = preg_replace('/[^0-9A-Za-z]/', '', $busca);

        return $consulta->where(function (Builder $grupo) use ($busca, $colunas, $documento, $documentos) {
            foreach ($colunas as $coluna) {
                self::contem($grupo, $coluna, $busca);
            }
            if ($documento !== '' && preg_match('/\d/', $documento)) {
                foreach ($documentos as $coluna) {
                    self::contem($grupo, $coluna, $documento);
                }
            }
        });
    }

    private static function contem(Builder $grupo, string $coluna, string $valor): void
    {
        if (! str_contains($coluna, '.')) {
            $grupo->orWhereLike($coluna, "%{$valor}%");

            return;
        }

        [$relacao, $campo] = explode('.', $coluna, 2);
        $grupo->orWhereHas($relacao, fn (Builder $relacionada) => $relacionada->whereLike($campo, "%{$valor}%"));
    }
}
