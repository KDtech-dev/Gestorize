<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaEndereco;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMeuPerfilRequest extends FormRequest
{
    use ValidaEndereco;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizarEndereco();
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            ...$this->regrasEndereco(),
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId, 'id')],
            'current_password' => ['sometimes', 'nullable', 'string'],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
            'funcionario' => ['sometimes', 'array'],
            'funcionario.telefone' => ['nullable', 'string', 'max:20'],
            'funcionario.cpf' => ['sometimes', 'required', 'string', 'max:14', Rule::unique('funcionarios', 'cpf')->ignore($userId, 'id')],
            'funcionario.data_nascimento' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }
}
