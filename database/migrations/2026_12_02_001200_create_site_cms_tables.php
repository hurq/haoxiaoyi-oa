<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $t) {
            $t->id();
            $t->string('category', 20)->default('news')->comment('news=新闻 product=产品 feature=功能 guide=引导');
            $t->string('title', 160);
            $t->string('slug', 180)->unique();
            $t->string('summary', 300)->nullable();
            $t->longText('body')->nullable();
            $t->string('cover', 255)->nullable();
            $t->string('tags', 160)->nullable();
            $t->string('attachment', 255)->nullable();
            $t->string('seo_title', 160)->nullable();
            $t->string('seo_description', 255)->nullable();
            $t->boolean('published')->default(false);
            $t->integer('sort')->default(0);
            $t->unsignedInteger('view_count')->default(0);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->index(['published', 'category']);
        });

        Schema::create('site_settings', function (Blueprint $t) {
            $t->id();
            $t->string('home_hero_title', 160)->nullable();
            $t->string('home_hero_sub', 300)->nullable();
            $t->string('home_badge', 80)->nullable();
            $t->string('home_cta_text', 60)->nullable();
            $t->string('seo_site_name', 80)->default('好小蚁OA系统');
            $t->string('seo_title_suffix', 40)->default('好小蚁OA系统');
            $t->string('seo_description', 255)->nullable();
            $t->string('seo_keywords', 255)->nullable();
            $t->string('organization_name', 80)->default('福州好小蚁科技有限公司');
            $t->string('organization_url', 160)->default('https://web.fzant.com');
            $t->string('oa_url', 160)->default('https://oa.fzant.com');
            $t->string('logo_url', 255)->nullable();
            $t->string('footer_copyright', 160)->default('版权所有 © 好小蚁科技');
            $t->string('icp_number', 60)->default('闽ICP备2022019123号');
            $t->string('icp_url', 160)->default('https://beian.miit.gov.cn/');
            $t->string('police_number', 80)->default('闽公网安备 35011102350930号');
            $t->string('police_url', 200)->default('https://beian.mps.gov.cn/#/query/webSearch?code=35011102350930');
            $t->string('contact_phone', 30)->default('13107632710');
            $t->string('contact_email', 60)->default('83064001@qq.com');
            $t->string('contact_address', 160)->default('福建省福州市东泰禾SOHO C1-630');
            $t->string('version', 20)->default('v1.3.0');
            $t->string('download_url', 255)->nullable();
            $t->string('download_size', 40)->default('约 6 MB');
            $t->timestamps();
        });

        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 40)->unique();
            $t->string('name', 60);
            $t->string('tagline', 160)->nullable();
            $t->string('price_label', 40)->nullable();
            $t->text('permissions')->nullable();
            $t->unsignedInteger('max_users')->nullable();
            $t->string('color', 20)->default('#6f8f4f');
            $t->boolean('active')->default(true);
            $t->integer('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('plans');
    }
};
