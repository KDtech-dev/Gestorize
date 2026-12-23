<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'vendas.desconto',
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
        $permission = Permission::query()
            ->where('name', 'vendas.desconto')
            ->where('guard_name', 'api')
            ->first();

        if ($permission) {
            Role::query()->where('guard_name', 'api')->get()->each(
                fn (Role $role) => $role->revokePermissionTo($permission)
            );
            $permission->delete();
        }
    }
};
