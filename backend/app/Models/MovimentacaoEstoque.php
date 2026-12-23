<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class MovimentacaoEstoque extends Model
{
    use BelongsToOrganization, HasUuids;

    protected $table = 'movimentacoes_estoque';

    protected $fillable = [
        'produto_id', 'venda_id', 'usuario_id', 'usuario_nome',
        'tipo', 'quantidade', 'saldo_anterior', 'saldo_novo', 'motivo',
    ];

    protected function casts(): array
    {
        return ['quantidade' => 'float', 'saldo_anterior' => 'float', 'saldo_novo' => 'float'];
    }
}
