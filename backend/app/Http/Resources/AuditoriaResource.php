<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditoriaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'acao' => $this->acao,
            'entidade' => $this->entidade,
            'entidade_id' => $this->entidade_id,
            'entidade_nome' => $this->entidade_nome,
            'usuario_id' => $this->usuario_id,
            'usuario' => $this->usuario_nome,
            'antes' => $this->antes,
            'depois' => $this->depois,
            'created_at' => $this->created_at,
        ];
    }
}
