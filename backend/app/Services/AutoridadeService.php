<?php

namespace App\Services;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Exceptions\DomainException;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AutoridadeService
{
    private const NIVEIS = [
        'admin' => 3,
        'gestor' => 2,
        'funcionario' => 1,
    ];

    public function garantirGestaoDe(User $ator, User $alvo): void
    {
        if ($ator->is($alvo) || $ator->isAdmin()) {
            return;
        }

        if ($this->nivel($alvo) > $this->nivel($ator)) {
            $this->negar('Você não pode alterar uma conta com perfil superior ao seu.');
        }

        if ($ator->can(PermissionEnum::ACESSOS_GERENCIAR->value)) {
            return;
        }

        if (array_diff($this->permissoesDe($alvo), $this->permissoesDe($ator)) !== []) {
            $this->negar('Você não pode alterar uma conta com mais permissões que a sua.');
        }
    }

    public function garantirAtribuicaoDePapel(User $ator, ?User $alvo, string $papel): void
    {
        $papelAtual = $alvo?->getRoleNames()->first();
        if ($papelAtual === $papel) {
            return;
        }

        if ($alvo && $ator->is($alvo)) {
            $this->negar('Você não pode alterar o próprio perfil de acesso.');
        }

        if ($ator->isAdmin()) {
            return;
        }

        if (($alvo || $papel !== RoleEnum::FUNCIONARIO->value) && ! $ator->can(PermissionEnum::ACESSOS_GERENCIAR->value)) {
            $this->negar('Você não tem permissão para definir perfis de acesso.');
        }

        if ((self::NIVEIS[$papel] ?? 0) > $this->nivel($ator)) {
            $this->negar('Você não pode atribuir um perfil superior ao seu.');
        }
    }

    public function garantirConcessao(User $ator, User $alvo, array $permissoes): void
    {
        if (! $alvo->hasRole(RoleEnum::GESTOR->value) && in_array(PermissionEnum::VENDAS_ESTORNAR->value, $permissoes, true)) {
            throw ValidationException::withMessages([
                'permissions' => ['A permissão de estorno de vendas só pode ser atribuída a um gestor.'],
            ]);
        }

        if ($ator->isAdmin()) {
            return;
        }

        if (! $ator->can(PermissionEnum::ACESSOS_GERENCIAR->value)) {
            $this->negar('Você não tem permissão para gerenciar acessos.');
        }

        $novas = array_diff($permissoes, $this->permissoesDe($alvo));
        if (array_diff($novas, $this->permissoesDe($ator)) !== []) {
            $this->negar('Você só pode conceder permissões que a sua própria conta possui.');
        }
    }

    public function garantirOutroGestor(User $alvo): void
    {
        if (! $alvo->organization_id || ! $alvo->hasRole(RoleEnum::GESTOR->value)) {
            return;
        }

        Organization::query()->whereKey($alvo->organization_id)->lockForUpdate()->first();

        $existeOutro = User::withoutGlobalScopes()
            ->where('organization_id', $alvo->organization_id)
            ->whereKeyNot($alvo->getKey())
            ->role(RoleEnum::GESTOR->value, 'api')
            ->exists();

        if (! $existeOutro) {
            throw ValidationException::withMessages([
                'role' => ['A organização precisa ter pelo menos um gestor. Defina outro gestor antes de continuar.'],
            ]);
        }
    }

    private function nivel(User $usuario): int
    {
        return $usuario->getRoleNames()->map(fn ($papel) => self::NIVEIS[$papel] ?? 0)->max() ?? 0;
    }

    private function permissoesDe(User $usuario): array
    {
        return $usuario->getAllPermissions()->pluck('name')->unique()->values()->all();
    }

    private function negar(string $mensagem): never
    {
        throw new DomainException($mensagem, Response::HTTP_FORBIDDEN);
    }
}
