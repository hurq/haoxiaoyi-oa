<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 请假申请改为"先提交、审批时再定假种"（小公司：不给员工看假种）
        if (Schema::hasColumn('leave_requests', 'leave_type_id')) {
            Schema::table('leave_requests', function (Blueprint $table) {
                $table->unsignedBigInteger('leave_type_id')->nullable()->change();
            });
        }

        // 租户级开关：假种/额度是否对员工可见
        if (!Schema::hasColumn('company_settings', 'leave_types_visible_to_employee')) {
            Schema::table('company_settings', function (Blueprint $table) {
                $table->boolean('leave_types_visible_to_employee')->default(false)->after('contract_warn_days');
            });
        }

        // 开放平台 Token（公众号/小程序/钉钉 H5 复用）
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('token_hash', 64)->unique();
            $table->string('name', 60)->default('api');
            $table->string('client', 30)->nullable()->comment('mp=小程序 oa=公众号 app ios android');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
        if (Schema::hasColumn('company_settings', 'leave_types_visible_to_employee')) {
            Schema::table('company_settings', fn (Blueprint $t) => $t->dropColumn('leave_types_visible_to_employee'));
        }
    }
};