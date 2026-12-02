<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 资料库 / 账号密码本
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->unsignedBigInteger('owner_employee_id')->nullable()->index()->comment('创建人员工ID');
            $table->string('title', 120);
            $table->string('category', 30)->default('note')->comment('note=资料 credential=账号密码 file=文件');
            $table->mediumText('content')->nullable();
            $table->boolean('secret')->default(false)->comment('敏感内容加密存储');
            $table->string('file_path')->nullable();
            $table->string('file_name', 160)->nullable();
            $table->string('file_mime', 80)->nullable();
            $table->unsignedInteger('file_size')->default(0);
            $table->text('remark')->nullable();
            $table->timestamps();
        });

        // 备用金流水支持凭证图片
        if (!Schema::hasColumn('reserve_transactions', 'voucher_path')) {
            Schema::table('reserve_transactions', function (Blueprint $table) {
                $table->string('voucher_path')->nullable()->after('attachment');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
        if (Schema::hasColumn('reserve_transactions', 'voucher_path')) {
            Schema::table('reserve_transactions', fn (Blueprint $t) => $t->dropColumn('voucher_path'));
        }
    }
};