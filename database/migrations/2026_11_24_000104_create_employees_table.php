<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 员工档案（业务实体，关联登录账户 user_id 可空——如仅建档未开号）。
 * 生命周期：pending(待入职) -> onboarded(在职) -> resigned(离职) -> closed(账户已关闭)
 * 合同：纸质扫描归档，记录签约状态/类型/期限/扫描件。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('user_id')->nullable()->index()->comment('登录账户');
            $table->unsignedBigInteger('department_id')->nullable()->index();
            $table->unsignedBigInteger('manager_employee_id')->nullable()->index()->comment('直属上级(员工)');
            $table->string('employee_no', 50)->comment('工号');
            $table->string('name');
            $table->string('phone', 20)->index();
            $table->string('id_card', 30)->nullable()->comment('身份证(加密存储建议)');
            $table->string('gender', 10)->nullable();
            $table->string('position', 100)->nullable()->comment('岗位');
            $table->string('bank_account', 60)->nullable()->comment('工资卡号');
            $table->string('bank_name', 100)->nullable();

            $table->date('entry_date')->nullable()->comment('入职日期(用工之日)');
            $table->unsignedTinyInteger('probation_months')->nullable()->comment('试用期');
            $table->date('regularization_date')->nullable()->comment('转正日期');
            $table->date('resignation_date')->nullable()->comment('离职日期');

            $table->enum('status', ['pending', 'onboarded', 'resigned', 'closed'])->default('pending')->comment('在职状态');
            $table->enum('employment_type', ['full_time', 'labor', 'probation', 'intern', 'part_time'])->default('full_time')->comment('用工形式');

            // —— 劳动合同（纸质扫描归档）——
            $table->enum('contract_status', ['none', 'pending_sign', 'signed', 'expired'])->default('none')->comment('合同状态');
            $table->enum('contract_type', ['fixed', 'open', 'intern', 'labor_dispatch'])->nullable()->comment('合同类型');
            $table->date('contract_start')->nullable();
            $table->date('contract_end')->nullable();
            $table->string('contract_scan_path')->nullable()->comment('合同扫描件存储路径');
            $table->timestamp('contract_signed_at')->nullable()->comment('归档签约时间');

            // —— 社保 ——
            $table->boolean('has_social_insurance')->default(false)->comment('是否缴纳医社保');
            $table->date('insurance_start_month')->nullable()->comment('社保起缴月');

            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'employee_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
