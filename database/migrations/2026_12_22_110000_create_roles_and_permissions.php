<?php

use App\Actions\Users\SyncRolesAction;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The roles and permissions of RoleEnum and PermissionEnum exist in every database, seeded or not.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(SyncRolesAction::class)->syncRoles();
    }

    public function down(): void
    {
        DB::table('model_has_roles')->delete();
        DB::table('role_has_permissions')->delete();
        DB::table('roles')->delete();
        DB::table('permissions')->delete();
    }
};
