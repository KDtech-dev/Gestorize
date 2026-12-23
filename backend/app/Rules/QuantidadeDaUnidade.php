<?php

namespace App\Rules;

use App\Models\UnidadeMedida;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class QuantidadeDaUnidade implements ValidationRule
{
    public const MAXIMO = 999999999;

    public function __construct(private ?string $unidadeId) {}

    public static function aceita(?UnidadeMedida $unidade, mixed $quantidade): bool
    {
        return $unidade?->permite_fracao || (float) $quantidade === floor((float) $quantidade);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $unidade = $this->unidadeId ? UnidadeMedida::find($this->unidadeId) : null;

        if ($unidade && is_numeric($value) && ! self::aceita($unidade, $value)) {
            $fail("A unidade {$unidade->nome} só aceita quantidade inteira.");
        }
    }
}
