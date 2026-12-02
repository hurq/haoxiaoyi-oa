<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 考勤域：打卡记录、每日考勤汇总、补卡申请、加班申请。
 * 弹性工时 + 大小周排班 + GPS 100m 围栏 + 迟到/早退/缺卡判定 + 外勤。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('punch_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->date('work_date')->index();
            $table->dateTime('at')->comment('实际打卡时刻');
            $table->enum('type', ['in', 'out'])->index();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->decimal('distance_m', 8, 1)->nullable()->comment('与公司坐标距离(米)');
            $table->boolean('in_range')->nullable()->comment('是否在允许范围内');
            $table->enum('source', ['normal', 'outdoor', 'patch'])->default('normal')->comment('来源:正常/外勤/补卡');
            $table->string('photo')->nullable()->comment('外勤拍照');
            $table->string('remark')->nullable();
            $table->enum('status', ['success', 'rejected'])->default('success');
            $table->string('reject_reason', 120)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('attendance_daily', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->date('work_date');
            $table->boolean('is_workday')->default(true)->comment('是否应出勤(大小周)');
            $table->time('first_in')->nullable();
            $table->time('last_out')->nullable();
            $table->unsignedInteger('work_minutes')->default(0);
            $table->unsignedSmallInteger('required_minutes')->default(0)->comment('当日应做工时(分钟)');
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->unsignedSmallInteger('early_minutes')->default(0);
            $table->unsignedTinyInteger('outdoor_count')->default(0);
            $table->enum('status', ['normal', 'late', 'early', 'late_early', 'missing_in', 'missing_out', 'absent', 'rest', 'leave', 'outing'])->default('normal');
            $table->boolean('has_full_attendance')->default(false)->comment('满勤: 无迟到早退缺卡请假旷工');
            $table->json('detail')->nullable();
            $table->unsignedTinyInteger('mood')->nullable()->comment('心情打卡 0-6');
            $table->timestamps();
            $table->unique(['company_id', 'employee_id', 'work_date'], 'att_daily_unique');
        });

        Schema::create('attendance_patches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->date('work_date');
            $table->enum('type', ['in', 'out']);
            $table->time('time');
            $table->string('reason', 500);
            $table->string('photo')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->unsignedBigInteger('approver_employee_id')->nullable();
            $table->text('approve_remark')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->date('work_date');
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->decimal('hours', 5, 2)->default(0);
            $table->string('reason', 500);
            $table->enum('settlement', ['pay', 'comp'])->default('pay')->comment('结算:加班费/调休');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->unsignedBigInteger('approver_employee_id')->nullable();
            $table->text('approve_remark')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');
        Schema::dropIfExists('attendance_patches');
        Schema::dropIfExists('attendance_daily');
        Schema::dropIfExists('punch_records');
    }
};
