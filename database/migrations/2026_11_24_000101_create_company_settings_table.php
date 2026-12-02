<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 租户考勤/薪资/合规配置（每个公司一套）。
 * - 地理围栏打卡（GPS + Haversine）
 * - 弹性上班窗口 + 标准工时 + 大小周
 * - 薪资项与社保费率（个人/单位），福州口径
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->unique();

            // —— 考勤 / 打卡 ——
            $table->string('company_name_on_attendance')->nullable();
            $table->decimal('geo_lat', 10, 7)->nullable()->comment('打卡中心点纬度');
            $table->decimal('geo_lng', 10, 7)->nullable()->comment('打卡中心点经度');
            $table->unsignedSmallInteger('geo_radius_m')->default(100)->comment('允许打卡半径(米)');
            $table->boolean('allow_outdoor_punch')->default(true)->comment('是否允许外勤打卡(需拍照备注)');
            $table->unsignedTinyInteger('max_late_minutes')->nullable()->comment('迟到判定阈值');
            $table->decimal('day_work_hours', 3, 1)->default(7.5)->comment('每日标准工时(弹性上班时长)');
            $table->unsignedSmallInteger('lunch_break_minutes')->default(90)->comment('午休时长(分钟), 不计入工时');
            $table->unsignedTinyInteger('week_work_hours')->default(40)->comment('每周标准工时');

            // —— 弹性上班 / 大小周 ——
            $table->time('flex_earliest_start')->default('07:00:00')->comment('弹性最早到岗');
            $table->time('flex_latest_start')->default('10:00:00')->comment('弹性最晚到岗');
            $table->time('flex_earliest_leave')->default('15:30:00')->comment('弹性最早离岗');
            $table->time('flex_latest_leave')->default('19:30:00')->comment('弹性最晚离岗');
            $table->date('big_small_week_start')->nullable()->comment('大小周起算日期(该周为大周:单休)');
            $table->boolean('big_week_single_rest')->default(true)->comment('大周单休(true)/双休(false)');

            // —— 试用期 / 合同 ——
            $table->unsignedTinyInteger('contract_warn_days')->default(20)->comment('合同到期/未签提前预警天数');
            $table->unsignedTinyInteger('default_probation_months')->default(1)->comment('默认试用期(月)');

            // —— 薪资 / 社保（福州口径，可在后台改）——
            $table->json('payroll_defaults')->nullable()->comment('默认薪资项结构(基本/满勤/岗位补贴/提成规则等)');
            $table->json('social_insurance_rates')->nullable()->comment('五险费率：个人/单位 各险种');
            $table->json('tax_config')->nullable()->comment('个税累计预扣配置');
            $table->decimal('min_wage', 10, 2)->nullable()->comment('当地最低工资(下限校验)');

            $table->json('extras')->nullable()->comment('其它可扩展配置');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
