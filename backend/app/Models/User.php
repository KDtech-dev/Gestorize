<?php

namespace App\Models;


use App\Enums\RoleEnum;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\BelongsToOrganization;

class User extends Authenticatable
{
    use Auditavel, HasApiTokens, HasRoles, HasFactory, Notifiable, HasUuids, BelongsToOrganization;

    private const DESCONTO_MAXIMO_PADRAO = 10;

    protected $guard_name = 'api';
    protected $fillable = [
        'id',
        'name',
        'email',
        'password',
        'must_change_password',
        'api_token',
        'avatar',
        'organization_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }


    public function getAvatarUrlAttribute(): ?string
    {
        if (!$this->avatar) {
            return null;
        }

        return Storage::disk('public')->url($this->avatar);
    }

    public function funcionario(): HasOne
    {
        return $this->hasOne(Funcionario::class, 'id', 'id');
    }

    public function getRoleEnumAttribute(): ?RoleEnum
    {
        $roleName = $this->getRoleNames()->first();

        return match ($roleName) {
            'admin' => RoleEnum::ADMIN,
            'gestor' => RoleEnum::GESTOR,
            'funcionario' => RoleEnum::FUNCIONARIO,
            default => null,
        };
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isGestor(): bool
    {
        return $this->hasRole('gestor');
    }

    public function isFuncionario(): bool
    {
        return $this->hasRole('funcionario');
    }

    public function descontoMaximoPercentual(): int
    {
        if (! $this->can('vendas.desconto')) {
            return 0;
        }

        return $this->isAdmin() || $this->isGestor() ? 100 : self::DESCONTO_MAXIMO_PADRAO;
    }
}
