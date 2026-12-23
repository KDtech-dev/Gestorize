<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DocumentoUnico implements ValidationRule
{
    public function __construct(private string $tabela, private string $coluna, private ?string $ignorarId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $limpa = "REPLACE(REPLACE(REPLACE({$this->coluna}, '.', ''), '-', ''), '/', '')";
        $repetido = DB::table($this->tabela)
            ->where('organization_id', Auth::user()?->organization_id)
            ->when($this->ignorarId, fn ($query) => $query->where('id', '<>', $this->ignorarId))
            ->whereRaw("{$limpa} = ?", [Documento::limpar($value)])
            ->exists();

        if ($repetido) {
            $fail('Este '.strtoupper($this->coluna).' já está cadastrado.');
        }
    }
}
