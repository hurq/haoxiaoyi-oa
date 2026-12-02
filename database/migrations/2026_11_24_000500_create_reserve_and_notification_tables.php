<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 备用金/费用：账户(额度池) + 流水(领取/花费/退回)。
 * 结余=期初 + 已批(领取+退回) - 已批花费，自动计算；低于预警线通知总后台。
 * 通知表 notifications 用于站内提醒总管理/财务。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reserve_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('name');
            $table->unsignedBigInteger('holder_employee_id')->nullable()->comment('保管人/负责人');
            $table->decimal('opening_balance', 12, 2)->default(0)->comment('期初余额');
            $table->decimal('threshold', 12, 2)->default(0)->comment('预警线:低于则通知总后台');
            $table->decimal('balance', 12, 2)->default(0)->comment('当前结余(自动算)');
            $table->enum('status', ['active', 'closed'])->default('active');
            $table->timestamps();
        });

        Schema::create('reserve_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('account_id')->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->enum('type', ['replenish', 'spend', 'refund'])->comment('领取/花费/退回');
            $table->decimal('amount', 12, 2);
            $table->string('category', 60)->nullable()->comment('用途分类');
            $table->string('description', 500)->comment('做什么花了多少');
            $table->string('attachment')->nullable();
            $table->date('occurred_at');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->unsignedBigInteger('approver_employee_id')->nullable();
            $table->string('approve_remark', 300)->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('type', 40);
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('link')->nullable();
            $table->string('audience_role', 40)->default('owner')->comment('面向角色:owner/finance');
            $table->boolean('is_read')->default(false)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('reserve_transactions');
        Schema::dropIfExists('reserve_accounts');
    }
};