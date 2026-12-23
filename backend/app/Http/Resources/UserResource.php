<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $podeVerDadosPessoais = $request->user()?->is($this->resource)
            || $request->user()?->hasRole('admin')
            || $request->user()?->can('users.dados_sensiveis.ver');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'organization_id' => $this->organization_id,
            'must_change_password' => (bool) $this->must_change_password,
            'organization_name' => $this->organization?->name,
            'organization' => $this->organization ? [
                'id' => $this->organization->id,
                'name' => $this->organization->name,
                'document' => $this->organization->document,
                'email' => $this->organization->email,
                'phone' => $this->organization->phone,
                'settings' => $this->organization->settings,
            ] : null,
            'avatar_url' => $this->avatar_url,
            'role' => $this->getRoleNames()->first(),
            'permissions' => $this->getAllPermissions()
                ->pluck('name')
                ->unique()
                ->values(),
            'desconto_maximo_percentual' => $this->descontoMaximoPercentual(),
            'funcionario' => $this->when($podeVerDadosPessoais, fn () => $this->whenLoaded(
                'funcionario',
                fn () => $this->funcionario ? [
                    'telefone' => $this->funcionario->telefone,
                    'cpf' => $this->funcionario->cpf,
                    'data_nascimento' => $this->funcionario->data_nascimento,
                    'endereco' => $this->funcionario->endereco
                        ? new EnderecoResource($this->funcionario->endereco)
                        : null,
                ] : null
            )),
        ];
    }
}
