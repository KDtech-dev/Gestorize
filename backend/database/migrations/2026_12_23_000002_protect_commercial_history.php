<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropForeign(['fornecedor_id']);
            $table->dropForeign(['categoria_id']);
        });
        Schema::table('produtos', function (Blueprint $table) {
            $table->uuid('categoria_id')->nullable()->change();
            $table->foreign('fornecedor_id')->references('id')->on('fornecedores')->restrictOnDelete();
            $table->foreign('categoria_id')->references('id')->on('categorias')->restrictOnDelete();
            $table->softDeletes();
        });
        Schema::table('orcamento_produtos', function (Blueprint $table) {
            $table->dropForeign(['produto_id']);
        });
        Schema::table('orcamento_produtos', function (Blueprint $table) {
            $table->foreign('produto_id')->references('id')->on('produtos')->restrictOnDelete();
        });
        Schema::table('orcamentos', function (Blueprint $table) {
            $table->dropForeign(['cliente_id']);
        });
        Schema::table('orcamentos', function (Blueprint $table) {
            $table->foreign('cliente_id')->references('id')->on('clientes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orcamentos', function (Blueprint $table) {
            $table->dropForeign(['cliente_id']);
        });
        Schema::table('orcamentos', function (Blueprint $table) {
            $table->foreign('cliente_id')->references('id')->on('clientes')->cascadeOnDelete();
        });
        Schema::table('orcamento_produtos', function (Blueprint $table) {
            $table->dropForeign(['produto_id']);
        });
        Schema::table('orcamento_produtos', function (Blueprint $table) {
            $table->foreign('produto_id')->references('id')->on('produtos')->cascadeOnDelete();
        });

        if (DB::table('produtos')->whereNull('categoria_id')->exists()) {
            $categoriaId = DB::table('categorias')->where('nome', 'Sem categoria')->value('id') ?? (string) Str::uuid();
            DB::table('categorias')->insertOrIgnore([
                'id' => $categoriaId, 'nome' => 'Sem categoria', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('produtos')->whereNull('categoria_id')->update(['categoria_id' => $categoriaId]);
        }

        Schema::table('produtos', function (Blueprint $table) {
            $table->dropForeign(['fornecedor_id']);
            $table->dropForeign(['categoria_id']);
        });
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->uuid('categoria_id')->nullable(false)->change();
            $table->foreign('fornecedor_id')->references('id')->on('fornecedores')->cascadeOnDelete();
            $table->foreign('categoria_id')->references('id')->on('categorias')->cascadeOnDelete();
        });
    }
};
