<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 假期域：假种配置(法定默认+可调)、请假条(按应出勤日计天数)、假期额度台账。
 * 法定假种默认：年假(按工龄5/10/15, 入职不满1年按比例)、病假(医疗期,带薪比例)、
 * 婚假(福建15天)、产假(福建158天)、陪产假(15天)、丧假(3天)、事假(无薪)、调休(消耗加班)。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('key', 40)->comment('annual/sick/marriage/maternity/paternity/bereavement/personal/comp/injury');
            $table->string('name');
            $table->boolean('paid')->default(true)->comment('是否带薪');
            $table->decimal('paid_ratio', 5, 2)->default(100)->comment('带薪比例%(病假等)');
            $table->decimal('quota_days', 6, 1)->nullable()->comment('年度额度(天); null=按法定规则动态计算');
            $table->boolean('deduct_from_overtime')->default(false)->comment('调休:消耗已批加班时长');
            $table->boolean('require_attachment')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['company_id', 'key']);
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->unsignedBigInteger('leave_type_id')->index();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('days', 6, 1)->default(0)->comment('按应出勤日折算天数');
            $table->string('reason', 500);
            $table->string('attachment')->nullable()->comment('证明附件(病假条等)');
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending')->index();
            $table->unsignedBigInteger('approver_employee_id')->nullable();
            $table->string('approve_remark', 300)->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
            $table->index(['start_date', 'end_date']);
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->unsignedBigInteger('leave_type_id')->index();
            $table->unsignedSmallInteger('year');
            $table->decimal('granted_days', 6, 1)->default(0);
            $table->decimal('used_days', 6, 1)->default(0);
            $table->timestamps();
            $table->unique(['employee_id', 'leave_type_id', 'year'], 'leave_balance_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_types');
    }
};
