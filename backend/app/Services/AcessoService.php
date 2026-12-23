<?php

namespace App\Services;

use App\Enums\RoleEnum;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Exceptions\DomainException;
use App\Http\Resources\PermissionResource;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AcessoService
{
    public function __construct(private AutoridadeService $autoridade, private AuditoriaService $auditoria) {}

    public function listarPapeis()
    {
        return Role::with('permissions:id,name')->get();
    }

    public function listarPermissoes(): array
    {
        $permissoes = Permission::query()
            ->where('guard_name', 'api')
            ->orderBy('name')
            ->get();

        return PermissionResource::collection($permissoes)
            ->resolve();
    }

    public function definirPermissoesDoPapel(
        string $roleId,
        array $permissoes
    ): Role {
        $role = Role::findOrFail($roleId);

        if ($role->name === RoleEnum::ADMIN->value) {
            throw new DomainException(
                'O papel admin possui poder máximo e não pode ser alterado.',
                Response::HTTP_FORBIDDEN
            );
        }

        if ($role->name !== RoleEnum::GESTOR->value && in_array('vendas.estornar', $permissoes, true)) {
            throw new DomainException(
                'A permissão de estorno de vendas só pode ser atribuída ao papel gestor.',
                Response::HTTP_FORBIDDEN
            );
        }

        $antes = $role->permissions->pluck('name')->sort()->values()->all();
        $role->syncPermissions($permissoes);
        $depois = $role->load('permissions:id,name')->permissions->pluck('name')->sort()->values()->all();
        $this->auditoria->acesso($role, ['permissoes' => $antes], ['permissoes' => $depois]);

        return $role->load('permissions:id,name');
    }

    public function definirPermissoesDoUsuario(
        string $userId,
        array $permissoes
    ): User {
        $user = User::findOrFail($userId);
        $this->autoridade->garantirGestaoDe(Auth::user(), $user);
        $this->autoridade->garantirConcessao(Auth::user(), $user, $permissoes);

        $permissoesDoPapel = $user->getPermissionsViaRoles()->pluck('name')->all();
        $permissoesExtras = array_values(array_diff($permissoes, $permissoesDoPapel));

        $antes = AuditoriaService::retratoDeAcesso($user);
        $user->syncPermissions($permissoesExtras);
        $this->auditoria->acesso($user, $antes, AuditoriaService::retratoDeAcesso($user));

        return $user;
    }
}
