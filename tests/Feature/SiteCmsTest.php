<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\SiteCmsSeeder;
use App\Models\User;
use App\Models\Article;
use Illuminate\Support\Facades\Hash;

class SiteCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteCmsSeeder::class);
    }

    public function test_public_marketing_pages_ok_and_seo(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('好小蚁OA系统')
            ->assertSee('application/ld+json')
            ->assertSee('SoftwareApplication', false)
            ->assertSee('/register');
        foreach (['/features', '/guide', '/pricing', '/about', '/news'] as $p) {
            $this->get($p)->assertOk();
        }
    }

    public function test_article_detail_with_schema(): void
    {
        $this->get('/news/haoxiaoyi-oa-free-launch')->assertOk()
            ->assertSee('好小蚁OA系统正式上线')
            ->assertSee('"@type":"Article"', false);
    }

    public function test_sitemap_robots_llms(): void
    {
        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('<urlset', false)
            ->assertSee('/news/haoxiaoyi-oa-free-launch', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');
        $this->get('/llms.txt')->assertOk()->assertSee('核心功能');
    }

    public function test_admin_requires_super_admin(): void
    {
        $normal = User::withoutGlobalScopes()->create([
            'company_id' => 1, 'name' => '普通', 'phone' => '13700000001',
            'password' => Hash::make('x123456'), 'status' => 'active',
        ]);
        $this->be($normal);
        $this->get('/admin/articles')->assertForbidden();

        $super = User::withoutGlobalScopes()->create([
            'company_id' => 0, 'name' => '超管', 'phone' => '13700000002',
            'password' => Hash::make('x123456'), 'is_super_admin' => true, 'status' => 'active',
        ]);
        $this->be($super);
        $this->get('/admin/articles')->assertOk()->assertSee('新建文章');
        $this->get('/admin/site/settings')->assertOk()->assertSee('官网设置');
    }

    public function test_super_admin_can_publish_article_to_front(): void
    {
        $super = User::withoutGlobalScopes()->create([
            'company_id' => 0, 'name' => '超管', 'phone' => '13700000003',
            'password' => Hash::make('x123456'), 'is_super_admin' => true, 'status' => 'active',
        ]);
        $this->be($super);
        $this->post('/admin/articles', [
            'category' => 'news', 'title' => '新上线公告', 'summary' => '摘要', 'body' => '<p>正文<script>alert(1)</script></p>', 'published' => 1,
        ])->assertRedirect(route('admin.articles'));

        $a = Article::withoutGlobalScopes()->where('title', '新上线公告')->first();
        $this->assertNotNull($a);
        $this->assertTrue($a->published);
        $this->assertStringNotContainsString('<script>', $a->body); // 消毒生效
        $this->get('/news/' . $a->slug)->assertOk()->assertSee('新上线公告');
        $this->get('/sitemap.xml')->assertSee($a->slug, false);
    }

    public function test_login_page_has_register_entry(): void
    {
        $this->get('/login')->assertOk()->assertSee('免费注册');
    }

    public function test_legal_pages_and_footer(): void
    {
        $this->get('/terms')->assertOk()->assertSee('服务条款');
        $this->get('/privacy')->assertOk()->assertSee('隐私政策');
        $this->get('/')->assertOk()->assertSee('/terms')->assertSee('/privacy');
        // 首页真实图片轮播，且不再有"苹果浏览器三圆点"样机(ff5f57)
        $home = $this->get('/')->getContent();
        $this->assertStringContainsString('id="caro"', $home);
        $this->assertStringContainsString('hero-team.jpg', $home);
        $this->assertStringNotContainsString('ff5f57', $home);
    }

    public function test_changelog_and_download_and_about_map(): void
    {
        $this->get('/changelog')->assertOk()->assertSee('更新日志');
        $this->get('/download')->assertOk(); // 无实体文件时渲染下载说明页
        $this->get('/about')->assertOk()->assertSee('百度地图导航')->assertSee('高德地图导航'); // 导航入口
    }

    public function test_admin_settings_expose_version_and_download_fields(): void
    {
        $super = User::withoutGlobalScopes()->create([
            'company_id' => 0, 'name' => '超管', 'phone' => '13700000009',
            'password' => Hash::make('x123456'), 'is_super_admin' => true, 'status' => 'active',
        ]);
        $this->be($super);
        $this->get('/admin/site/settings')->assertOk()
            ->assertSee('name="version"', false)->assertSee('name="download_url"', false);
        // 超管可更新版本与下载地址
        $this->post('/admin/site/settings', ['version' => 'v9.9.9', 'download_url' => 'https://example.com/oa.zip'])->assertRedirect();
        $this->assertEquals('v9.9.9', \App\Models\SiteSetting::current()->version);
        // 落地页始终可访问；实际下载走 /download/file，管理员自定义外链优先跳转
        $this->get('/download')->assertOk()->assertSee('源码');
        $this->get('/download/file')->assertRedirect('https://example.com/oa.zip');
    }
}
