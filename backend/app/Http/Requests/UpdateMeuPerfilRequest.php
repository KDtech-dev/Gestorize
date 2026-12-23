<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaEndereco;
use App\Rules\Documento;
use App\Rules\DocumentoUnico;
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
        $funcionario = $this->input('funcionario');
        if (is_array($funcionario) && array_key_exists('cpf', $funcionario)) {
            $this->merge(['funcionario' => [...$funcionario, 'cpf' => Documento::limpar($funcionario['cpf'])]]);
        }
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
            'funcionario.cpf' => ['sometimes', 'required', 'string', 'size:11', Documento::cpf($this->user()->funcionario?->cpf), new DocumentoUnico('funcionarios', 'cpf', $userId)],
            'funcionario.data_nascimento' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }
}
