<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Split Temp Bills (Temp PI / Temp TI / Temp Bill) and Receipts out of the
 * shared account.* permissions. Every role keeps what it could do before:
 * it gets each new permission whose account.* counterpart it already has.
 */
return new class extends Migration
{
    /** new permission => account permission it was carved out of */
    private const MAP = [
        'temp_bill.view'   => 'account.view',
        'temp_bill.create' => 'account.create',
        'temp_bill.edit'   => 'account.edit',
        'temp_bill.delete' => 'account.delete',
        'receipt.view'     => 'account.view',
        'receipt.edit'     => 'account.edit',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::MAP) as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        foreach (Role::where('guard_name', 'web')->with('permissions')->get() as $role) {
            $has = $role->permissions->pluck('name');
            $grant = collect(self::MAP)
                ->filter(fn ($old, $new) => $has->contains($old)
                    || in_array($role->name, ['Admin', 'Super Admin'], true))
                ->keys()
                ->all();
            if ($grant) {
                $role->givePermissionTo($grant);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::whereIn('name', array_keys(self::MAP))->where('guard_name', 'web')->get()
            ->each->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
