<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendas', function (Blueprint $table) {
            $table->string('idempotency_key', 64)->nullable();
            $table->char('idempotency_hash', 64)->nullable();
            $table->unique(['organization_id', 'idempotency_key'], 'vendas_org_key_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasIndex('vendas', 'vendas_org_rollback_index')) {
            Schema::table('vendas', fn (Blueprint $table) => $table->index('organization_id', 'vendas_org_rollback_index'));
        }
        Schema::table('vendas', function (Blueprint $table) {
            $table->dropUnique('vendas_org_key_unique');
            $table->dropColumn(['idempotency_key', 'idempotency_hash']);
        });
    }
};
