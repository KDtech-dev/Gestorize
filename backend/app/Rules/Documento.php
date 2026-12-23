<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Documento implements ValidationRule
{
    private function __construct(private string $tipo, private ?string $atual) {}

    public static function cpf(?string $atual = null): self
    {
        return new self('CPF', $atual);
    }

    public static function cnpj(?string $atual = null): self
    {
        return new self('CNPJ', $atual);
    }

    public static function limpar(mixed $valor): mixed
    {
        return is_string($valor) ? preg_replace('/[^0-9A-Z]/', '', strtoupper($valor)) : $valor;
    }

    public static function cpfValido(string $cpf): bool
    {
        if (! preg_match('/^\d{11}$/', $cpf) || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        return self::digitos(substr($cpf, 0, 9), range(2, 11)) === substr($cpf, 9);
    }

    public static function cnpjValido(string $cnpj): bool
    {
        if (! preg_match('/^[0-9A-Z]{12}\d{2}$/', $cnpj) || preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }

        return self::digitos(substr($cnpj, 0, 12), [2, 3, 4, 5, 6, 7, 8, 9, 2, 3, 4, 5, 6]) === substr($cnpj, 12);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $documento = self::limpar($value);

        if (! is_string($documento) || ($this->atual !== null && $documento === self::limpar($this->atual))) {
            return;
        }

        $valido = $this->tipo === 'CPF' ? self::cpfValido($documento) : self::cnpjValido($documento);
        if (! $valido) {
            $fail("Informe um {$this->tipo} válido.");
        }
    }

    private static function digitos(string $base, array $pesos): string
    {
        $digitos = '';

        for ($rodada = 0; $rodada < 2; $rodada++) {
            $soma = 0;
            foreach (array_reverse(str_split($base.$digitos)) as $posicao => $caractere) {
                $soma += (ord($caractere) - 48) * $pesos[$posicao];
            }
            $resto = $soma % 11;
            $digitos .= $resto < 2 ? 0 : 11 - $resto;
        }

        return $digitos;
    }
}
