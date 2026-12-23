<?php

namespace App\Http\Requests;

use App\Models\Cliente;
use App\Http\Requests\Concerns\ValidaEndereco;
use App\Rules\Documento;
use App\Rules\DocumentoUnico;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Override;

class UpdateClienteRequest extends FormRequest
{
    use ValidaEndereco;

    public function authorize(): bool
    {
        return $this->user()?->can('clientes.editar') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $data = $this->input();

        if (isset($data['cpf'])) {
            $data['cpf'] = preg_replace('/\D/', '', $data['cpf']);
        }

        if (isset($data['pf']['cpf'])) {
            $data['pf']['cpf'] = preg_replace('/\D/', '', $data['pf']['cpf']);
        }
        if (isset($data['pf']['rg'])) {
            $data['pf']['rg'] = strtoupper(preg_replace('/[^0-9x]/i', '', $data['pf']['rg']));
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

        if (isset($data['endereco']['cep'])) {
            $data['endereco']['cep'] = preg_replace(
                '/\D/',
                '',
                $data['endereco']['cep']
            );
        }

        if (isset($data['telefone'])) {
            $data['telefone'] = preg_replace(
                '/\D/',
                '',
                $data['telefone']
            );
        }

        if (isset($data['pf']['data_nascimento'])) {
            $data['pf']['data_nascimento'] = $this->formatDate(
                $data['pf']['data_nascimento']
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
        $cliente = Cliente::with(['dadosPf', 'dadosPj'])->find($this->route('id'));
        $pfId = $cliente?->dadosPf?->id;
        $pjId = $cliente?->dadosPj?->id;


        return [
            ...$this->regrasEndereco(),


            'nome' => ['sometimes', 'string', 'max:255',],
            'tipo' => ['sometimes', 'string', 'in:pf,pj',],
            'email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
                Rule::unique('clientes', 'email')->where('organization_id', $this->user()?->organization_id)->ignore($this->route('id'))
            ],
            'telefone' => ['sometimes', 'nullable', 'string', 'max:20',],
            'imagem' => ['sometimes', 'nullable', 'string', 'max:500',],


            'pf' => ['sometimes', 'array',],
            'pf.genero' => ['nullable', 'string', Rule::in(['masculino', 'feminino', 'outro',]),],
            'pf.rg' => ['sometimes', 'string', 'min:5', 'max:14', 'regex:/^\d{4,13}[0-9X]$/',],
            'pf.cpf' => [
                'sometimes',
                'string',
                'size:11',
                Documento::cpf($cliente?->dadosPf?->cpf),
                new DocumentoUnico('clientes_pf', 'cpf', $pfId),
            ],
            'pf.data_nascimento' => ['sometimes', 'nullable', 'date', 'before:today',],

            'pj' => ['sometimes', 'array',],
            'pj.cnpj' => [
                'sometimes',
                'string',
                'size:14',
                Documento::cnpj($cliente?->dadosPj?->cnpj),
                new DocumentoUnico('clientes_pj', 'cnpj', $pjId),
            ],
            'pj.razao_social' => ['sometimes', 'string', 'max:255',],
            'pj.nome_fantasia' => ['sometimes', 'nullable', 'string', 'max:255',],
            'pj.nome_responsavel' => ['sometimes', 'nullable', 'string', 'max:255',],
            'pj.cpf_responsavel' => ['sometimes', 'nullable', 'string', 'size:11', Documento::cpf($cliente?->dadosPj?->cpf_responsavel)],
            'pj.cargo_responsavel' => ['sometimes', 'nullable', 'string', 'max:100',],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo.in' => 'O tipo do cliente deve ser pessoa física ou jurídica.',
            'pf.genero.in' => 'Selecione um gênero válido.',
            'pf.cpf.size' => 'O CPF deve conter 11 dígitos.',
            'pf.data_nascimento.date' => 'Informe uma data de nascimento válida.',
            'pf.data_nascimento.before' => 'A data de nascimento deve ser anterior à data atual.',
            'pj.cnpj.size' => 'O CNPJ deve conter 14 caracteres.',
            'endereco.cep.size' => 'O CEP deve conter 8 dígitos.',
            'endereco.estado.size' => 'Informe a UF com 2 letras.',
        ];
    }
}
