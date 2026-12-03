<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('punch_locations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id');
            $t->string('name', 60);
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->integer('radius_m')->default(160);
            $t->boolean('enabled')->default(true);
            $t->integer('sort')->default(0);
            $t->timestamps();
            $t->index(['company_id', 'enabled']);
        });

        Schema::create('employee_punch_location', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('employee_id');
            $t->unsignedBigInteger('punch_location_id');
            $t->timestamps();
            $t->unique(['employee_id', 'punch_location_id'], 'epl_unique');
            $t->index('punch_location_id');
        });

        Schema::table('punch_records', function (Blueprint $t) {
            if (!Schema::hasColumn('punch_records', 'punch_location_id')) {
                $t->unsignedBigInteger('punch_location_id')->nullable()->after('distance_m');
            }
        });

        Schema::table('company_settings', function (Blueprint $t) {
            if (!Schema::hasColumn('company_settings', 'punch_multi_enabled')) {
                $t->boolean('punch_multi_enabled')->default(false)->after('allow_outdoor_punch');
            }
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $t) {
            if (Schema::hasColumn('company_settings', 'punch_multi_enabled')) {
                $t->dropColumn('punch_multi_enabled');
            }
        });
        Schema::table('punch_records', function (Blueprint $t) {
            if (Schema::hasColumn('punch_records', 'punch_location_id')) {
                $t->dropColumn('punch_location_id');
            }
        });
        Schema::dropIfExists('employee_punch_location');
        Schema::dropIfExists('punch_locations');
    }
};
