<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            if (!Schema::hasColumn('employees', 'outdoor_allowed')) {
                $t->boolean('outdoor_allowed')->default(false)->after('status')->comment('是否允许外勤打卡(按人员授权)');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            if (Schema::hasColumn('employees', 'outdoor_allowed')) {
                $t->dropColumn('outdoor_allowed');
            }
        });
    }
};
