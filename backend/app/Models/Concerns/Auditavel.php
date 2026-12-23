<?php

namespace App\Models\Concerns;

use App\Services\AuditoriaService;

trait Auditavel
{
    protected static function bootAuditavel(): void
    {
        static::updated(fn ($model) => app(AuditoriaService::class)->alteracao($model));
        static::deleted(fn ($model) => app(AuditoriaService::class)->exclusao($model));
    }
}
