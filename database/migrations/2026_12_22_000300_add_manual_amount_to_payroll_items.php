<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_items', function (Blueprint $t) {
            if (!Schema::hasColumn('payroll_items', 'manual_net')) {
                $t->decimal('manual_net', 10, 2)->nullable()->after('manual_base')->comment('人工录入的实发金额，覆盖全部计算；用于补录历史已发工资');
            }
            if (!Schema::hasColumn('payroll_items', 'manual_gross')) {
                $t->decimal('manual_gross', 10, 2)->nullable()->after('manual_net')->comment('人工录入的应发金额；为空时取实发');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $t) {
            foreach (['manual_net', 'manual_gross'] as $c) {
                if (Schema::hasColumn('payroll_items', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
    }
};
