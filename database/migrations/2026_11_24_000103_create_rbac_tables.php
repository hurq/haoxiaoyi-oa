<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RBAC：角色(按租户) + 权限(全局目录) + 角色权限 + 用户角色。
 * 数据范围 scope：self / dept(本部门及下属) / company(全公司) / all(平台)。
 * 内置角色：总管理、财务、经理、员工、HR；scope 决定能看谁的考勤/薪资。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('name');
            $table->string('slug', 80);
            $table->enum('scope', ['self', 'dept', 'company', 'all'])->default('self')->comment('数据范围');
            $table->boolean('is_system')->default(false)->comment('内置角色不可删');
            $table->text('remark')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'slug']);
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique()->comment('如 attendance.view / payroll.manage');
            $table->string('name');
            $table->string('group', 60)->comment('分组: 考勤/请假/薪资/备用金/员工/系统');
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('role_id')->index();
            $table->unsignedBigInteger('permission_id')->index();
            $table->unique(['role_id', 'permission_id']);
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('role_id')->index();
            $table->unique(['user_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
