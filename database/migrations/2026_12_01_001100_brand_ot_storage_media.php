<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('company_settings', 'site_name')) {
            Schema::table('company_settings', function (Blueprint $table) {
                // 品牌自定义
                $table->string('site_name', 60)->nullable()->after('company_name_on_attendance');
                $table->string('brand_text', 60)->nullable()->comment('顶栏/侧栏显示名')->after('site_name');
                $table->string('logo_path')->nullable()->after('brand_text');
                $table->string('favicon_path')->nullable()->after('logo_path');
                $table->string('login_bg_path')->nullable()->after('favicon_path');
                $table->string('copyright', 120)->nullable()->after('login_bg_path');
                $table->string('icp_number', 60)->nullable()->after('copyright');
                // 加班结算
                $table->boolean('overtime_pay_enabled')->default(false)->after('icp_number')->comment('false=默认调休');
                $table->decimal('ot_rate_weekday', 3, 1)->default(1.5)->after('overtime_pay_enabled');
                $table->decimal('ot_rate_restday', 3, 1)->default(2.0)->after('ot_rate_weekday');
                $table->decimal('ot_rate_holiday', 3, 1)->default(3.0)->after('ot_rate_restday');
                // 地图选点 key
                $table->string('amap_key', 120)->nullable()->after('ot_rate_holiday')->comment('高德Web端JS API Key');
                // 附件存储
                $table->string('storage_driver', 20)->default('local')->after('amap_key')->comment('local|s3(兼容阿里/腾讯/华为/七牛S3网关)');
                $table->json('storage_config')->nullable()->after('storage_driver')
                    ->comment('bucket/key/secret/region/endpoint/domain');
            });
        }

        // 图片库 / 媒体
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('name', 180);
            $table->string('path', 300);
            $table->string('disk', 20)->default('public');
            $table->string('mime', 80)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('usage', 40)->nullable()->comment('logo/bg/voucher/doc/other');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};