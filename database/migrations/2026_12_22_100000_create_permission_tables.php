<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The tables of spatie/laravel-permission: roles, permissions and who holds them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->string('name')->comment('What the permission allows, a value of PermissionEnum');
            $table->string('guard_name')->comment('Auth guard the permission applies to, always web');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id()->comment('Primary key');
            $table->string('name')->comment('The role, a value of RoleEnum');
            $table->string('guard_name')->comment('Auth guard the role applies to, always web');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->foreignId('permission_id')->comment('The permission granted directly, not through a role')->constrained()->cascadeOnDelete();
            $table->string('model_type')->comment('Morph alias of the model holding the permission, the user class');
            $table->unsignedBigInteger('model_id')->comment('ID of the model holding the permission');

            $table->primary(['permission_id', 'model_id', 'model_type'], 'model_has_permissions_permission_model_type_primary');
            $table->index(['model_id', 'model_type'], 'model_has_permissions_model_id_model_type_index');
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->foreignId('role_id')->comment('The role held')->constrained()->cascadeOnDelete();
            $table->string('model_type')->comment('Morph alias of the model holding the role, the user class');
            $table->unsignedBigInteger('model_id')->comment('ID of the model holding the role');

            $table->primary(['role_id', 'model_id', 'model_type'], 'model_has_roles_role_model_type_primary');
            $table->index(['model_id', 'model_type'], 'model_has_roles_model_id_model_type_index');
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->foreignId('permission_id')->comment('The permission the role grants')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->comment('The role granting it')->constrained()->cascadeOnDelete();

            $table->primary(['permission_id', 'role_id'], 'role_has_permissions_permission_id_role_id_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');
    }
};
