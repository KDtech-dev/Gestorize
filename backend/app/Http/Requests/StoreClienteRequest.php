<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaEndereco;
use App\Rules\Documento;
use App\Rules\DocumentoUnico;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class StoreClienteRequest extends FormRequest
{
    use ValidaEndereco;

    public function authorize(): bool
    {
        return $this->user()?->can('clientes.criar') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $data = $this->input();

        if (isset($data['telefone'])) {
            $data['telefone'] = preg_replace('/\D/', '', $data['telefone']);
        }

        if (isset($data['endereco']['cep'])) {
            $data['endereco']['cep'] = preg_replace('/\D/', '', $data['endereco']['cep']);
        }

        if (isset($data['pf']['cpf'])) {
            $data['pf']['cpf'] = preg_replace('/\D/', '', $data['pf']['cpf']);
        }

        if (isset($data['pf']['rg'])) {
            $data['pf']['rg'] = strtoupper(preg_replace('/[^0-9x]/i', '', $data['pf']['rg']));
        }

        if (isset($data['pf']['data_nascimento'])) {
            $data['pf']['data_nascimento'] = $this->formatDate(
                $data['pf']['data_nascimento']
            );
        }

        if (isset($data['pj']['cnpj'])) {
            $data['pj']['cnpj'] = Documento::limpar($data['pj']['cnpj']);
        }

        if (isset($data['pj']['cpf_responsavel'])) {
            $data['pj']['cpf_responsavel'] = preg_replace(
                '/\D/',
                '',
                $data['pj']['cpf_responsavel']
            );
        }

        $this->replace($data);
    }

    private function formatDate(?string $date): ?string
    {
        if (empty($date)) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $date, $matches)) {
            return $matches[3] . '-' . $matches[2] . '-' . $matches[1];
        }

        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $date, $matches)) {
            return $matches[3] . '-' . $matches[2] . '-' . $matches[1];
        }

        return $date;
    }

    public function rules(): array
    {
        return [
            ...$this->regrasEndereco(),

            'nome' => ['required', 'string', 'max:255',],
            'tipo' => ['required', 'string', Rule::in(['pf', 'pj']),],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('clientes', 'email')->where('organization_id', $this->user()?->organization_id),],
            'telefone' => ['nullable', 'string', 'max:20',],

            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048',],


            'pf' => ['required_if:tipo,pf', 'array',],
            'pf.genero' => ['nullable', 'string', Rule::in(['masculino', 'feminino', 'outro',]),],
            'pf.rg' => ['required_if:tipo,pf', 'string', 'min:5', 'max:14', 'regex:/^\d{4,13}[0-9X]$/',],
            'pf.cpf' => ['required_if:tipo,pf', 'string', 'size:11', Documento::cpf(), new DocumentoUnico('clientes_pf', 'cpf'),],
            'pf.data_nascimento' => ['required_if:tipo,pf', 'date', 'before:today',],

            'pj' => ['required_if:tipo,pj', 'array',],
            'pj.cnpj' => ['required_if:tipo,pj', 'string', 'size:14', Documento::cnpj(), new DocumentoUnico('clientes_pj', 'cnpj'),],
            'pj.razao_social' => ['required_if:tipo,pj', 'string', 'max:255',],
            'pj.nome_fantasia' => ['nullable', 'string', 'max:255',],
            'pj.nome_responsavel' => ['required_if:tipo,pj', 'string', 'max:255',],
            'pj.cpf_responsavel' => ['required_if:tipo,pj', 'string', 'size:11', Documento::cpf()],
            'pj.cargo_responsavel' => ['nullable', 'string', 'max:100',],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome completo do cliente.',
            'tipo.in' => 'O tipo do cliente deve ser pessoa física ou jurídica.',
            'pf.required_if' => 'Informe os dados da pessoa física.',
            'pf.rg.required_if' => 'Informe o RG.',
            'pf.rg.min' => 'O RG deve conter pelo menos 5 caracteres.',
            'pf.rg.max' => 'O RG deve conter no máximo 14 caracteres.',
            'pf.rg.regex' => 'Informe um RG válido, usando números e X no final quando houver.',
            'pf.cpf.required_if' => 'Informe o CPF.',
            'pf.cpf.size' => 'O CPF deve conter 11 dígitos.',
            'pf.data_nascimento.required_if' => 'Informe a data de nascimento.',
            'pj.cnpj.required_if' => 'Informe o CNPJ.',
            'pj.razao_social.required_if' => 'Informe a razão social.',
            'pj.nome_responsavel.required_if' => 'Informe o nome do responsável.',
            'pj.cpf_responsavel.required_if' => 'Informe o CPF do responsável.',
            'pf.data_nascimento.before' => 'A data de nascimento deve ser anterior à data atual.',
            'pj.required_if' => 'Informe os dados da pessoa jurídica.',
            'pj.cnpj.size' => 'O CNPJ deve conter 14 caracteres.',
            'pj.cpf_responsavel.size' => 'O CPF do responsável deve conter 11 dígitos.',
            'endereco.cep.size' => 'O CEP deve conter 8 dígitos.',
            'endereco.estado.size' => 'Informe a UF com 2 letras.',
        ];
    }
}
