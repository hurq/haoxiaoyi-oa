<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 社保起缴规则：0=入职即缴；N=入职满 N 个月才开始缴纳（试用期可不缴）
        if (!Schema::hasColumn('company_settings', 'social_insurance_after_months')) {
            Schema::table('company_settings', function (Blueprint $table) {
                $table->unsignedTinyInteger('social_insurance_after_months')->default(0)->after('social_insurance_rates');
            });
        }

        // 员工档案附件：劳动合同 / 身份证 / 学历证书 / 其它存档
        Schema::create('employee_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->string('type', 20)->comment('contract/id_card/diploma/other');
            $table->string('title', 120)->nullable();
            $table->string('path');
            $table->string('mime', 80)->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_files');
        if (Schema::hasColumn('company_settings', 'social_insurance_after_months')) {
            Schema::table('company_settings', fn (Blueprint $t) => $t->dropColumn('social_insurance_after_months'));
        }
    }
};