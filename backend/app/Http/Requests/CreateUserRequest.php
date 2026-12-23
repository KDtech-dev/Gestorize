<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaEndereco;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateUserRequest extends FormRequest
{
    use ValidaEndereco;

    public function authorize(): bool
    {
        $alteraAcessos = $this->exists('permissions') || $this->input('role') === 'gestor';

        return ! $alteraAcessos || $this->user()?->can('acessos.gerenciar') === true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizarEndereco();
    }

    public function rules(): array
    {
        return [
            'name'                        => ['required', 'string', 'max:255'],
            'email'                       => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'                    => ['required', 'string', 'min:8', 'confirmed'],
            'role'                        => ['required', 'string', 'exists:roles,name', 'not_in:admin'],
            'funcionario.telefone'        => ['nullable', 'string', 'max:20'],
            'funcionario.data_nascimento' => ['nullable', 'date'],
            'funcionario.cpf'             => ['required', 'string', 'size:11', Rule::unique('funcionarios', 'cpf')->where('organization_id', $this->user()?->organization_id)],
            'endereco.cep'                => ['required', 'string', 'size:8'],
            'endereco.logradouro'         => ['required', 'string', 'max:255'],
            'endereco.numero'             => ['required', 'string', 'max:20'],
            'endereco.complemento'        => ['nullable', 'string', 'max:255'],
            'endereco.bairro'             => ['required', 'string', 'max:255'],
            'endereco.cidade'             => ['required', 'string', 'max:255'],
            'endereco.estado'             => ['required', 'string', 'size:2'],
            'permissions'   => ['sometimes', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ];
    }
}
