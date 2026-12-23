<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaEndereco;
use App\Rules\Documento;
use App\Rules\DocumentoUnico;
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
        $funcionario = $this->input('funcionario');
        if (is_array($funcionario) && array_key_exists('cpf', $funcionario)) {
            $this->merge(['funcionario' => [...$funcionario, 'cpf' => Documento::limpar($funcionario['cpf'])]]);
        }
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
            'funcionario.cpf'             => ['required', 'string', 'size:11', Documento::cpf(), new DocumentoUnico('funcionarios', 'cpf')],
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
