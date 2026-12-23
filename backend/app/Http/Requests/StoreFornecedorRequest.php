<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaEndereco;
use App\Rules\Documento;
use App\Rules\DocumentoUnico;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\BelongsToCurrentOrganization;

class StoreFornecedorRequest extends FormRequest
{
    use ValidaEndereco;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizarEndereco();
        if ($this->has('cnpj')) {
            $this->merge(['cnpj' => Documento::limpar($this->input('cnpj'))]);
        }
    }

    public function rules(): array
    {
        return [
            ...$this->regrasEndereco(),
            'nome' => ['required', 'string', 'max:255',],
            'cnpj' => ['required', 'string', 'size:14', Documento::cnpj(), new DocumentoUnico('fornecedores', 'cnpj'),],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('fornecedores', 'email')->where('organization_id', $this->user()?->organization_id),],
            'telefone' => ['required', 'string', 'max:20',],
            'ramo_atividade' => ['nullable', 'string', 'max:255',],
            'categoria_ids' => ['sometimes', 'array'],
            'categoria_ids.*' => ['uuid', 'distinct', new BelongsToCurrentOrganization('categorias')],
            'nome_responsavel' => ['nullable', 'string', 'max:255',],
            'chave_pix' => ['nullable', 'string', 'max:255',],
            'endereco_id' => ['nullable', 'uuid', new BelongsToCurrentOrganization('enderecos')],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do fornecedor é obrigatório.',
            'cnpj.size' => 'O CNPJ deve conter 14 caracteres.',
            'cnpj.required' => 'O CNPJ do fornecedor é obrigatório.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado para outro fornecedor.',
            'telefone.required' => 'O telefone do fornecedor é obrigatório.',
            'endereco_id.uuid' => 'O identificador do endereço deve ser um UUID válido.',
            'endereco_id.exists' => 'O endereço informado não foi encontrado.',
        ];
    }
}
