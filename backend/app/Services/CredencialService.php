<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class CredencialService
{
    public function exigirSenhaAtual(User $usuario, array $dados): void
    {
        $trocaSenha = filled($dados['password'] ?? null);
        $trocaEmail = isset($dados['email']) && $dados['email'] !== $usuario->email;

        if (! $trocaSenha && ! $trocaEmail) {
            return;
        }

        if (blank($dados['current_password'] ?? null)) {
            throw ValidationException::withMessages([
                'current_password' => ['Informe sua senha atual para alterar o e-mail ou a senha.'],
            ]);
        }

        if (! Hash::check($dados['current_password'], $usuario->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['A senha atual informada está incorreta.'],
            ]);
        }
    }

    public function revogarSessoes(User $usuario, bool $manterAtual = false): void
    {
        $tokenAtual = $usuario->currentAccessToken();

        $usuario->tokens()
            ->when(
                $manterAtual && $tokenAtual instanceof PersonalAccessToken,
                fn ($tokens) => $tokens->whereKeyNot($tokenAtual->getKey())
            )
            ->delete();
    }
}
