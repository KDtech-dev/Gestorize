<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Auditoria extends Model
{
    use BelongsToOrganization, HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'auditoria';

    protected $fillable = [
        'organization_id', 'usuario_id', 'usuario_nome', 'acao', 'entidade', 'entidade_id', 'entidade_nome', 'antes', 'depois',
    ];

    protected function casts(): array
    {
        return ['antes' => 'array', 'depois' => 'array'];
    }
}
