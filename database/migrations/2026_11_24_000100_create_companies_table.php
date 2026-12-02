<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 租户（公司）。SaaS 开户即在此建一条记录。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('公司全称');
            $table->string('code', 50)->unique()->comment('租户编码/统一社会信用代码');
            $table->string('contact_phone', 20)->nullable();
            $table->string('address')->nullable()->comment('地址');
            $table->enum('plan', ['free', 'trial', 'standard', 'pro'])->default('free')->comment('套餐');
            $table->enum('status', ['active', 'suspended'])->default('active')->comment('租户状态');
            $table->date('trial_ends_at')->nullable();
            $table->timestamp('activated_at')->nullable()->comment('开户时间');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
