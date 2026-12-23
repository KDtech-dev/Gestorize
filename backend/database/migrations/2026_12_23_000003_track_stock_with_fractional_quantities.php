<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->decimal('estoque', 12, 3)->default(0)->change();
            $table->decimal('porcentagem_lucro', 8, 2)->change();
        });
        Schema::table('orcamento_produtos', function (Blueprint $table) {
            $table->decimal('quantidade', 12, 3)->change();
            $table->decimal('subtotal', 12, 2)->change();
        });
        Schema::table('orcamentos', function (Blueprint $table) {
            $table->decimal('valor_total', 12, 2)->default(0)->change();
        });
        Schema::table('venda_itens', function (Blueprint $table) {
            $table->decimal('quantidade', 12, 3)->change();
        });
        Schema::table('unidades_medida', function (Blueprint $table) {
            $table->boolean('permite_fracao')->default(false);
        });
        DB::table('unidades_medida')->whereIn('sigla', ['KG', 'G', 'L', 'ML', 'M'])->update(['permite_fracao' => true]);

        Schema::create('movimentacoes_estoque', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->nullable()->constrained('organizations')->cascadeOnDelete();
            $table->foreignUuid('produto_id')->constrained('produtos')->cascadeOnDelete();
            $table->foreignUuid('venda_id')->nullable()->constrained('vendas')->nullOnDelete();
            $table->foreignUuid('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('usuario_nome')->nullable();
            $table->string('tipo', 20);
            $table->decimal('quantidade', 12, 3);
            $table->decimal('saldo_anterior', 12, 3);
            $table->decimal('saldo_novo', 12, 3);
            $table->string('motivo')->nullable();
            $table->timestamps();
            $table->index(['produto_id', 'created_at']);
        });
    }

    public function down(): void
    {
        $semVolta = [
            'produtos com estoque fracionado' => DB::table('produtos')->whereRaw('ROUND(estoque) <> estoque')->exists(),
            'produtos com margem acima de 999,99%' => DB::table('produtos')->where('porcentagem_lucro', '>', 999.99)->exists(),
            'itens de orçamento fracionados' => DB::table('orcamento_produtos')->whereRaw('ROUND(quantidade) <> quantidade')->exists(),
            'itens de venda fracionados' => DB::table('venda_itens')->whereRaw('ROUND(quantidade) <> quantidade')->exists(),
            'orçamentos acima do limite antigo' => DB::table('orcamentos')->where('valor_total', '>', 99999999.99)->exists(),
        ];

        if ($motivos = array_keys(array_filter($semVolta))) {
            throw new RuntimeException('Rollback recusado para não perder dados: '.implode(', ', $motivos).'.');
        }

        Schema::dropIfExists('movimentacoes_estoque');
        Schema::table('unidades_medida', fn (Blueprint $table) => $table->dropColumn('permite_fracao'));
        Schema::table('venda_itens', fn (Blueprint $table) => $table->unsignedInteger('quantidade')->change());
        Schema::table('orcamentos', fn (Blueprint $table) => $table->decimal('valor_total', 10, 2)->default(0)->change());
        Schema::table('orcamento_produtos', function (Blueprint $table) {
            $table->integer('quantidade')->change();
            $table->decimal('subtotal', 10, 2)->change();
        });
        Schema::table('produtos', function (Blueprint $table) {
            $table->integer('estoque')->default(0)->change();
            $table->decimal('porcentagem_lucro', 5, 2)->change();
        });
    }
};
