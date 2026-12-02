<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 部门（树形，按租户隔离）。数据范围 RBAC：经理看本部门及下属部门。
 * lft/rgt 采用简单 parent + 通过应用层递归；此处保留 parent_id + path 便于范围查询。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->string('name');
            $table->string('code', 50)->nullable();
            $table->string('path')->nullable()->comment('物化路径, 如 1/4/9, 便于子树数据范围过滤');
            $table->unsignedBigInteger('manager_employee_id')->nullable()->comment('部门负责人(员工ID)');
            $table->unsignedInteger('sort')->default(0);
            $table->enum('status', ['active', 'disabled'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
