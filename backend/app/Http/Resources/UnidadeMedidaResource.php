<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnidadeMedidaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'sigla' => $this->sigla,
            'permite_fracao' => (bool) $this->permite_fracao,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}