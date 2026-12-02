<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 安全/审计：登录日志 + 设备/客户端识别 + 异常登录标记 + 通用操作审计日志。
 * 满足"监控异常登录、识别客户端(手机/电脑浏览器)"。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('identifier', 40)->comment('登录输入的手机号');
            $table->boolean('success');
            $table->string('fail_reason', 60)->nullable()->comment('密码错误/账户锁定/不存在');
            $table->string('ip', 45)->nullable();
            $table->string('country', 40)->nullable();
            $table->string('region', 40)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->string('device_type', 20)->nullable()->comment('mobile/desktop/tablet/unknown');
            $table->string('browser', 60)->nullable();
            $table->string('os', 60)->nullable();
            $table->boolean('is_anomalous')->default(false)->comment('异常登录(异地/新设备/爆破)');
            $table->string('anomaly_reason', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('fingerprint', 120)->comment('设备指纹(ua+ip段hash)');
            $table->string('device_type', 20)->nullable();
            $table->timestamp('first_seen_at')->nullable()->useCurrent();
            $table->timestamp('last_seen_at')->nullable()->useCurrent();
            $table->boolean('trusted')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'fingerprint']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('action', 120)->comment('如 payroll.approve / employee.resign');
            $table->string('subject_type', 80)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('ip', 45)->nullable();
            $table->json('properties')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('user_devices');
        Schema::dropIfExists('login_logs');
    }
};
