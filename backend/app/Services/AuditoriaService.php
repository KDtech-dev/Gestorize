<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class AuditoriaService
{
    private const IGNORADOS = ['id', 'organization_id', 'created_at', 'updated_at', 'deleted_at', 'estoque', 'remember_token', 'api_token'];
    private const PROTEGIDOS = ['password', 'cpf', 'rg', 'cpf_responsavel', 'chave_pix'];

    public function alteracao(Model $model): void
    {
        $depois = Arr::except($model->getChanges(), self::IGNORADOS);

        if ($depois !== []) {
            $antes = array_intersect_key($model->getRawOriginal(), $depois);
            $this->registrar('alteracao', $model, $antes, $depois);
        }
    }

    public function exclusao(Model $model): void
    {
        $this->registrar('exclusao', $model, Arr::except($model->getRawOriginal(), self::IGNORADOS), []);
    }

    public function acesso(Model $model, array $antes, array $depois): void
    {
        if ($antes != $depois) {
            $this->registrar('acesso', $model, $antes, $depois);
        }
    }

    public function listar(array $filtros): LengthAwarePaginator
    {
        return Auditoria::query()
            ->when($filtros['entidade'] ?? null, fn ($query, $valor) => $query->where('entidade', $valor))
            ->when($filtros['entidade_id'] ?? null, fn ($query, $valor) => $query->where('entidade_id', $valor))
            ->when($filtros['acao'] ?? null, fn ($query, $valor) => $query->where('acao', $valor))
            ->when($filtros['inicio'] ?? null, fn ($query, $valor) => $query->where('created_at', '>=', "{$valor} 00:00:00"))
            ->when($filtros['fim'] ?? null, fn ($query, $valor) => $query->where('created_at', '<=', "{$valor} 23:59:59"))
            ->latest()
            ->orderByDesc('id')
            ->paginate(30);
    }

    public static function retratoDeAcesso(User $user): array
    {
        $user->unsetRelation('roles')->unsetRelation('permissions');

        return [
            'papel' => $user->getRoleNames()->first(),
            'permissoes' => $user->getDirectPermissions()->pluck('name')->sort()->values()->all(),
        ];
    }

    private function registrar(string $acao, Model $model, array $antes, array $depois): void
    {
        $autor = Auth::user();
        $excluiuASi = $acao === 'exclusao' && $autor && (string) $model->getKey() === (string) $autor->getKey();

        Auditoria::create([
            'organization_id' => $model->organization_id ?? $autor?->organization_id,
            'usuario_id' => $excluiuASi ? null : $autor?->getKey(),
            'usuario_nome' => $autor?->name,
            'acao' => $acao,
            'entidade' => $model->getTable(),
            'entidade_id' => (string) $model->getKey(),
            'entidade_nome' => $model->nome ?? $model->name ?? $model->titulo ?? $model->razao_social,
            'antes' => $this->proteger($antes),
            'depois' => $this->proteger($depois),
        ]);
    }

    private function proteger(array $valores): array
    {
        return collect($valores)
            ->map(fn ($valor, $campo) => in_array($campo, self::PROTEGIDOS, true) && filled($valor) ? '[protegido]' : $valor)
            ->all();
    }
}
