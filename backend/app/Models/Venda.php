<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToOrganization;

class Venda extends Model
{
    use HasUuids, BelongsToOrganization;

    protected $fillable = ['usuario_id', 'idempotency_key', 'idempotency_hash', 'cliente_id', 'orcamento_id', 'cliente_nome', 'forma_pagamento', 'desconto', 'valor_total', 'vendido_em', 'status', 'estornada_em', 'estornada_por', 'estornada_autorizada_por', 'estornada_autorizada_nome'];

    protected function casts(): array
    {
        return ['valor_total' => 'decimal:2', 'desconto' => 'decimal:2', 'vendido_em' => 'datetime', 'estornada_em' => 'datetime'];
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function orcamento()
    {
        return $this->belongsTo(Orcamento::class);
    }

    public function itens()
    {
        return $this->hasMany(VendaItem::class);
    }

    public function estornadaPor()
    {
        return $this->belongsTo(User::class, 'estornada_por');
    }

    public function estornadaAutorizadaPor()
    {
        return $this->belongsTo(User::class, 'estornada_autorizada_por');
    }
}
