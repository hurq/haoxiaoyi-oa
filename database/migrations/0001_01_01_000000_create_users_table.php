<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 账户表（登录用）：手机号 + 密码登录，多租户。
 * 与「员工档案 employees」分离：account 是登录凭证，employee 是业务档案。
 * 跨租户登录唯一性用 (company_id, phone) 复合唯一。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index()->comment('所属租户(公司)ID，无DB外键，便于多租户与排序解耦');
            $table->string('name')->comment('姓名');
            $table->string('phone', 20)->comment('登录手机号');
            $table->string('password')->comment('密码哈希');
            $table->boolean('is_super_admin')->default(false)->comment('平台超管(开户/SaaS管理)');
            $table->enum('status', ['active', 'disabled', 'locked'])->default('active')->comment('账户状态：正常/禁用(离职关账)/锁定');
            $table->string('avatar')->nullable()->comment('头像路径');
            $table->unsignedTinyInteger('failed_login_count')->default(0)->comment('连续登录失败次数');
            $table->timestamp('locked_until')->nullable()->comment('锁定截止时间');
            $table->timestamp('password_changed_at')->nullable()->comment('改密时间');
            $table->timestamp('last_login_at')->nullable()->comment('最近登录');
            $table->string('last_login_ip', 45)->nullable()->comment('最近登录IP');
            $table->rememberToken();
            $table->timestamps();

            $table->unique(['company_id', 'phone']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
