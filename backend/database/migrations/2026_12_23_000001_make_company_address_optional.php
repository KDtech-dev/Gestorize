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
        Schema::table('clientes_pj', function (Blueprint $table) {
            $table->dropForeign(['endereco_id']);
        });
        Schema::table('clientes_pj', function (Blueprint $table) {
            $table->uuid('endereco_id')->nullable()->change();
            $table->foreign('endereco_id')->references('id')->on('enderecos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        DB::table('clientes_pj')->whereNull('endereco_id')->orderBy('id')->get(['id', 'cliente_id', 'organization_id'])->each(
            function ($clientePj): void {
                $enderecoId = DB::table('clientes')->where('id', $clientePj->cliente_id)->value('endereco_id');

                if (! $enderecoId) {
                    $enderecoId = (string) Str::uuid();
                    DB::table('enderecos')->insert([
                        'id' => $enderecoId,
                        'organization_id' => $clientePj->organization_id,
                        'cep' => '', 'logradouro' => '', 'numero' => '', 'bairro' => '', 'cidade' => '', 'estado' => '',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                DB::table('clientes_pj')->where('id', $clientePj->id)->update(['endereco_id' => $enderecoId]);
            }
        );

        Schema::table('clientes_pj', function (Blueprint $table) {
            $table->dropForeign(['endereco_id']);
        });
        Schema::table('clientes_pj', function (Blueprint $table) {
            $table->uuid('endereco_id')->nullable(false)->change();
            $table->foreign('endereco_id')->references('id')->on('enderecos')->cascadeOnDelete();
        });
    }
};
