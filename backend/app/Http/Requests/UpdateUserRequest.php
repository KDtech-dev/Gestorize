<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaEndereco;
use App\Models\Funcionario;
use App\Rules\Documento;
use App\Rules\DocumentoUnico;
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
        $funcionario = $this->input('funcionario');
        if (is_array($funcionario) && array_key_exists('cpf', $funcionario)) {
            $this->merge(['funcionario' => [...$funcionario, 'cpf' => Documento::limpar($funcionario['cpf'])]]);
        }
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
            'funcionario.cpf'             => ['sometimes', 'required', 'string', 'size:11', Documento::cpf(Funcionario::whereKey($userId)->value('cpf')), new DocumentoUnico('funcionarios', 'cpf', $userId)],
            'permissions'   => ['sometimes', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ];
    }
}
