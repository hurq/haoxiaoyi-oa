<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 薪资域：员工薪资结构、月度核算批次、工资条明细。
 * 合规：基本+满勤+岗位补贴+业绩提成、考勤/无薪假扣款、加班费(1.5/2/3)、
 * 五险个人/单位、个税累计预扣预缴(国标)。公司缴纳部分仅在后台可见。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_structures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('employee_id')->unique();
            $table->decimal('base_wage', 10, 2)->default(0)->comment('基本工资(福州基本工资)');
            $table->decimal('post_allowance', 10, 2)->default(0)->comment('岗位补贴');
            $table->decimal('attendance_bonus', 10, 2)->default(100)->comment('满勤奖');
            $table->decimal('social_base', 10, 2)->nullable()->comment('社保缴费基数;null=按基本工资');
            $table->decimal('special_deduction_monthly', 10, 2)->default(0)->comment('专项附加扣除(月)');
            $table->date('effective_from')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('period', 7)->comment('YYYY-MM');
            $table->enum('status', ['draft', 'confirmed', 'paid'])->default('draft')->index();
            $table->unsignedInteger('employee_count')->default(0);
            $table->decimal('total_gross', 12, 2)->default(0);
            $table->decimal('total_net', 12, 2)->default(0);
            $table->unsignedBigInteger('generated_by')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'period']);
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('run_id')->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->string('period', 7)->index();

            $table->decimal('days_expected', 4, 1)->default(0);
            $table->decimal('days_actual', 4, 1)->default(0);
            $table->boolean('full_attendance')->default(false);

            $table->decimal('base_wage', 10, 2)->default(0);
            $table->decimal('attendance_bonus', 10, 2)->default(0);
            $table->decimal('post_allowance', 10, 2)->default(0);
            $table->decimal('commission', 10, 2)->default(0)->comment('业绩提成');
            $table->decimal('overtime_pay', 10, 2)->default(0);
            $table->decimal('other_add', 10, 2)->default(0);

            $table->decimal('attendance_deduct', 10, 2)->default(0)->comment('迟到早退旷工扣款');
            $table->decimal('leave_deduct', 10, 2)->default(0)->comment('无薪假/病假扣款');

            $table->decimal('gross', 10, 2)->default(0)->comment('应发合计');
            $table->decimal('social_personal', 10, 2)->default(0)->comment('五险个人(前台可见)');
            $table->decimal('social_company', 10, 2)->default(0)->comment('五险单位(前台隐藏)');
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('net', 10, 2)->default(0)->comment('实发');

            $table->json('social_detail')->nullable();
            $table->json('tax_detail')->nullable();
            $table->json('breakdown')->nullable();

            $table->enum('status', ['draft', 'confirmed', 'paid'])->default('draft');
            $table->dateTime('paid_at')->nullable();
            $table->string('receipt_path')->nullable()->comment('打款回单截图');
            $table->string('remark', 300)->nullable();
            $table->timestamps();
            $table->unique(['run_id', 'employee_id'], 'payroll_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('salary_structures');
    }
};