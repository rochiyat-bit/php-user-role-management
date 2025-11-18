<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableNames = config('permission.table_names');

        // Enhance roles table
        Schema::table($tableNames['roles'], function (Blueprint $table) {
            $table->string('slug', 50)->unique()->after('name');
            $table->text('description')->nullable()->after('slug');
            $table->integer('level')->default(0)->after('description');
            $table->boolean('is_system_role')->default(false)->after('level');

            $table->index('slug');
        });

        // Enhance permissions table
        Schema::table($tableNames['permissions'], function (Blueprint $table) {
            $table->string('slug', 100)->unique()->after('name');
            $table->text('description')->nullable()->after('slug');
            $table->string('group_name', 50)->nullable()->after('description');

            $table->index('slug');
            $table->index('group_name');
        });

        // Enhance model_has_roles (role_user) table with additional tracking fields
        Schema::table($tableNames['model_has_roles'], function (Blueprint $table) {
            $table->unsignedBigInteger('assigned_by')->nullable()->after('model_type');
            $table->timestamp('assigned_at')->useCurrent()->after('assigned_by');
            $table->timestamp('expires_at')->nullable()->after('assigned_at');

            $table->foreign('assigned_by')->references('id')->on('users')->onDelete('set null');
        });

        // Enhance model_has_permissions (permission_user) table with additional tracking fields
        Schema::table($tableNames['model_has_permissions'], function (Blueprint $table) {
            $table->unsignedBigInteger('assigned_by')->nullable()->after('model_type');
            $table->timestamp('assigned_at')->useCurrent()->after('assigned_by');

            $table->foreign('assigned_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = config('permission.table_names');

        Schema::table($tableNames['model_has_permissions'], function (Blueprint $table) {
            $table->dropForeign(['assigned_by']);
            $table->dropColumn(['assigned_by', 'assigned_at']);
        });

        Schema::table($tableNames['model_has_roles'], function (Blueprint $table) {
            $table->dropForeign(['assigned_by']);
            $table->dropColumn(['assigned_by', 'assigned_at', 'expires_at']);
        });

        Schema::table($tableNames['permissions'], function (Blueprint $table) {
            $table->dropIndex(['slug']);
            $table->dropIndex(['group_name']);
            $table->dropColumn(['slug', 'description', 'group_name']);
        });

        Schema::table($tableNames['roles'], function (Blueprint $table) {
            $table->dropIndex(['slug']);
            $table->dropColumn(['slug', 'description', 'level', 'is_system_role']);
        });
    }
};
