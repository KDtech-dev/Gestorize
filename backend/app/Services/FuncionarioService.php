<?php

namespace App\Services;

use App\Models\Funcionario;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FuncionarioService
{
    private const CAMPOS_USER = ['name', 'email'];
    private const CAMPOS_PERFIL = ['telefone', 'data_nascimento', 'cpf'];

    public function __construct(
        private AutoridadeService $autoridade,
        private CredencialService $credenciais,
        private EnderecoService $enderecos,
        private AuditoriaService $auditoria,
    ) {}

    public function criar(array $dados): Funcionario
    {
        return DB::transaction(function () use ($dados) {
            $papel = $dados['role'] ?? 'funcionario';
            $this->autoridade->garantirAtribuicaoDePapel(Auth::user(), null, $papel);

            $endereco = $this->enderecos->salvar(null, $dados['endereco'] ?? null);

            $user = User::create([
                'name' => $dados['name'],
                'email' => $dados['email'],
                'password' => $dados['password'],
                'must_change_password' => true,
            ]);

            $user->syncRoles([$papel]);
            $this->definirPermissoes($user, $dados);

            $funcionario = $user->funcionario()->create([
                ...Arr::only($dados, self::CAMPOS_PERFIL),
                'endereco_id' => $endereco?->id ?? ($dados['endereco_id'] ?? null),
            ]);

            return $this->carregar($funcionario);
        });
    }

    public function listar(): LengthAwarePaginator
    {
        return Funcionario::query()
            ->whereHas('user', fn ($query) => $query->whereDoesntHave(
                'roles',
                fn ($roles) => $roles->where('name', 'admin'),
            ))
            ->with(['user.roles.permissions', 'user.permissions', 'endereco'])
            ->latest()
            ->orderBy('id')
            ->paginate(15);
    }

    public function buscar(string $id): Funcionario
    {
        return Funcionario::with(['user.roles.permissions', 'user.permissions', 'endereco'])->findOrFail($id);
    }

    public function atualizar(string $id, array $dados): Funcionario
    {
        return DB::transaction(function () use ($id, $dados) {
            $funcionario = Funcionario::with(['user', 'endereco'])->findOrFail($id);
            $user = $funcionario->user;
            $ator = Auth::user();
            $acessoAnterior = AuditoriaService::retratoDeAcesso($user);
            $proprio = $user->is($ator);

            $this->autoridade->garantirGestaoDe($ator, $user);
            if ($proprio) {
                $this->credenciais->exigirSenhaAtual($user, $dados);
            }
            $this->definirPapel($user, $dados);

            $user->fill(Arr::only($dados, self::CAMPOS_USER));
            $trocaCredencial = $user->isDirty('email');
            if (filled($dados['password'] ?? null)) {
                $user->password = $dados['password'];
                $user->must_change_password = $user->must_change_password || ! $proprio;
                $trocaCredencial = true;
            }
            $user->save();

            if ($trocaCredencial) {
                $this->credenciais->revogarSessoes($proprio ? $ator : $user, $proprio);
            }

            $funcionario->fill(Arr::only($dados, [...self::CAMPOS_PERFIL, 'endereco_id']))->save();

            if (is_array($dados['endereco'] ?? null)) {
                $endereco = $this->enderecos->salvar($funcionario->endereco, $dados['endereco']);
                $funcionario->update(['endereco_id' => $endereco?->id]);
            }

            $this->definirPermissoes($user, $dados);
            $this->auditoria->acesso($user, $acessoAnterior, AuditoriaService::retratoDeAcesso($user));

            return $this->carregar($funcionario);
        });
    }

    public function deletar(string $id): void
    {
        $avatar = DB::transaction(function () use ($id) {
            $funcionario = Funcionario::with(['user', 'endereco'])->findOrFail($id);
            $user = $funcionario->user;

            $this->autoridade->garantirGestaoDe(Auth::user(), $user);
            $this->autoridade->garantirOutroGestor($user);

            $avatar = $user->avatar;
            $user->tokens()->delete();
            $user->delete();
            $funcionario->endereco?->delete();

            return $avatar;
        });

        if ($avatar) {
            Storage::disk('public')->delete($avatar);
        }
    }

    private function definirPapel(User $user, array $dados): void
    {
        $papel = $dados['role'] ?? null;
        if ($papel === null || $user->hasRole($papel)) {
            return;
        }

        $this->autoridade->garantirAtribuicaoDePapel(Auth::user(), $user, $papel);
        if ($papel !== 'gestor') {
            $this->autoridade->garantirOutroGestor($user);
            if ($user->hasDirectPermission('vendas.estornar')) {
                $user->revokePermissionTo('vendas.estornar');
            }
        }
        $user->syncRoles([$papel]);
    }

    private function definirPermissoes(User $user, array $dados): void
    {
        if (! array_key_exists('permissions', $dados)) {
            return;
        }

        $permissoes = $dados['permissions'] ?? [];
        $this->autoridade->garantirConcessao(Auth::user(), $user, $permissoes);
        $doPapel = $user->getPermissionsViaRoles()->pluck('name')->all();
        $user->syncPermissions(array_values(array_diff($permissoes, $doPapel)));
    }

    private function carregar(Funcionario $funcionario): Funcionario
    {
        return $funcionario->fresh(['user.roles.permissions', 'user.permissions', 'endereco']);
    }
}
