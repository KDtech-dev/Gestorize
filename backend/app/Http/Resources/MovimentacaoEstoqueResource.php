<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovimentacaoEstoqueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'quantidade' => $this->quantidade,
            'saldo_anterior' => $this->saldo_anterior,
            'saldo_novo' => $this->saldo_novo,
            'motivo' => $this->motivo,
            'usuario' => $this->usuario_nome,
            'venda_id' => $this->venda_id,
            'created_at' => $this->created_at,
        ];
    }
}
