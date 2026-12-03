<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_claims', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id');
            $t->string('bill_no', 30);
            $t->unsignedBigInteger('employee_id');
            $t->string('title', 120);
            $t->string('category', 20)->default('other')->comment('travel交通/meal餐饮/office办公/reception招待/comm通讯/trip差旅/other其他');
            $t->decimal('total_amount', 12, 2)->default(0);
            $t->text('reason')->nullable();
            $t->enum('status', ['pending', 'approved', 'paid', 'rejected', 'canceled'])->default('pending');
            $t->unsignedBigInteger('approver_employee_id')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->string('approve_remark', 200)->nullable();
            $t->unsignedBigInteger('payer_employee_id')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->string('payment_method', 20)->nullable()->comment('wechat/alipay/bank/cash');
            $t->string('payment_voucher', 255)->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'bill_no'], 'expense_bill_unique');
            $t->index(['company_id', 'status']);
            $t->index(['employee_id', 'status']);
        });

        Schema::create('expense_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id');
            $t->unsignedBigInteger('claim_id');
            $t->date('expense_date');
            $t->string('category', 20)->default('other');
            $t->decimal('amount', 12, 2);
            $t->string('remark', 200)->nullable();
            $t->text('receipts')->nullable()->comment('json array of media urls');
            $t->timestamps();
            $t->index('claim_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_items');
        Schema::dropIfExists('expense_claims');
    }
};
