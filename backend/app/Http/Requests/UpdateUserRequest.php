<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaEndereco;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        $userId = $this->route('user');

        return [
            ...$this->regrasEndereco(),
            'name'                        => ['sometimes', 'string', 'max:255'],
            'email'                       => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($userId)],
            'current_password'            => ['sometimes', 'nullable', 'string'],
            'password'                    => ['sometimes', 'string', 'min:8', 'confirmed'],
            'role'                        => ['sometimes', 'string', 'exists:roles,name', 'not_in:admin'],
            'funcionario.telefone'        => ['sometimes', 'nullable', 'string', 'max:20'],
            'funcionario.data_nascimento' => ['sometimes', 'nullable', 'date'],
            'funcionario.cpf'             => ['sometimes', 'required', 'string', 'size:11', Rule::unique('funcionarios', 'cpf')->where('organization_id', $this->user()?->organization_id)->ignore($userId, 'id')],
            'permissions'   => ['sometimes', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ];
    }
}
