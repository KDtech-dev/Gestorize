<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(
        private FuncionarioService $funcionarios,
        private CredencialService $credenciais,
        private EnderecoService $enderecos,
    ) {}

    public function atualizarMeuPerfil(User $user, array $dados): User
    {
        return DB::transaction(function () use ($user, $dados) {
            $this->credenciais->exigirSenhaAtual($user, $dados);

            $trocaCredencial = filled($dados['password'] ?? null) || $dados['email'] !== $user->email;
            $user->fill(Arr::only($dados, ['name', 'email']));
            if (filled($dados['password'] ?? null)) {
                $user->password = $dados['password'];
            }
            $user->save();

            if ($trocaCredencial) {
                $this->credenciais->revogarSessoes($user, true);
            }

            $funcionario = $user->funcionario;
            if ($funcionario && isset($dados['funcionario'])) {
                $funcionario->update($dados['funcionario']);
            }

            if ($funcionario && isset($dados['endereco'])) {
                $endereco = $this->enderecos->salvar($funcionario->endereco, $dados['endereco']);
                $funcionario->update(['endereco_id' => $endereco?->id]);
            }

            return $user->fresh()->load(['roles.permissions', 'permissions', 'funcionario.endereco']);
        });
    }

    public function criar(array $dados): User
    {
        return $this->buscar($this->funcionarios->criar($this->paraFuncionario($dados))->id);
    }

    public function listar(): LengthAwarePaginator
    {
        return User::with(['roles.permissions', 'permissions', 'organization', 'funcionario.endereco'])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15);
    }

    public function buscar(string $id): User
    {
        return User::with(['roles.permissions', 'permissions', 'funcionario.endereco'])->findOrFail($id);
    }

    public function atualizar(string $id, array $dados): User
    {
        $this->funcionarios->atualizar($id, $this->paraFuncionario($dados));

        return $this->buscar($id);
    }

    public function deletar(string $id): void
    {
        $this->funcionarios->deletar($id);
    }

    private function paraFuncionario(array $dados): array
    {
        return [...Arr::except($dados, 'funcionario'), ...($dados['funcionario'] ?? [])];
    }
}
