<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('leave_requests', 'half_day')) {
            Schema::table('leave_requests', function (Blueprint $table) {
                // 半天假（仅单日可选）：计 0.5 天，扣款/额度按半天
                $table->boolean('half_day')->default(false)->after('days');
                $table->string('half_period', 10)->nullable()->after('half_day')->comment('am=上午 pm=下午');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('leave_requests', 'half_day')) {
            Schema::table('leave_requests', fn (Blueprint $t) => $t->dropColumn(['half_day', 'half_period']));
        }
    }
};