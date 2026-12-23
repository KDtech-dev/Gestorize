<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDICES = [
        'vendas' => ['vendas_org_data_index' => ['organization_id', 'vendido_em']],
        'orcamentos' => [
            'orcamentos_org_criacao_index' => ['organization_id', 'created_at'],
            'orcamentos_org_data_index' => ['organization_id', 'data_orcamento', 'created_at'],
            'orcamentos_org_aprovacao_index' => ['organization_id', 'aprovado_em'],
        ],
        'clientes' => [
            'clientes_org_criacao_index' => ['organization_id', 'created_at'],
            'clientes_org_nome_index' => ['organization_id', 'nome'],
        ],
        'produtos' => ['produtos_org_criacao_index' => ['organization_id', 'created_at']],
    ];

    public function up(): void
    {
        foreach (self::INDICES as $tabela => $indices) {
            Schema::table($tabela, function (Blueprint $table) use ($indices) {
                foreach ($indices as $nome => $colunas) {
                    $table->index($colunas, $nome);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDICES as $tabela => $indices) {
            Schema::table($tabela, function (Blueprint $table) use ($indices) {
                foreach (array_keys($indices) as $nome) {
                    $table->dropIndex($nome);
                }
            });
        }
    }
};
