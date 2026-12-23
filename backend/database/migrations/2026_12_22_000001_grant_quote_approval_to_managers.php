<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'orcamentos.aprovar',
            'guard_name' => 'api',
        ]);

        Role::query()
            ->where('name', 'gestor')
            ->where('guard_name', 'api')
            ->first()
            ?->givePermissionTo($permission);
    }

    public function down(): void
    {
        Role::query()
            ->where('name', 'gestor')
            ->where('guard_name', 'api')
            ->first()
            ?->revokePermissionTo('orcamentos.aprovar');
    }
};
