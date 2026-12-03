<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Support\HtmlSanitizer;
use App\Services\MediaService;
use App\Services\UploadRejectedException;
use Illuminate\Http\UploadedFile;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    // ---------- HTML 消毒 ----------
    public function test_sanitizer_strips_script_and_event_and_bad_scheme(): void
    {
        $cases = [
            '<p>正常文本</p>' => '<p>正常文本</p>',
        ];
        $this->assertSame('<p>正常文本</p>', HtmlSanitizer::clean('<p>正常文本</p>'));

        // script 连内容删除
        $this->assertStringNotContainsString('alert', HtmlSanitizer::clean('<div>a<script>alert(1)</script>b</div>'));

        // onerror 事件属性剥离，img 保留
        $img = HtmlSanitizer::clean('<img src="/storage/x.png" onerror="alert(1)">');
        $this->assertStringNotContainsString('onerror', $img);
        $this->assertStringContainsString('/storage/x.png', $img);

        // 未加引号的 javascript: 也必须清除
        $a1 = HtmlSanitizer::clean('<a href=javascript:alert(1)>x</a>');
        $this->assertStringNotContainsString('javascript', $a1);

        // 实体编码的 javascript: 变体
        $a2 = HtmlSanitizer::clean('<a href="&#106;avascript:alert(1)">x</a>');
        $this->assertStringNotContainsString('avascript', $a2);

        // 伪协议 data:text/html 被拒，data:image 允许
        $a3 = HtmlSanitizer::clean('<a href="data:text/html,<script>1</script>">x</a>');
        $this->assertStringNotContainsString('data:text', $a3);

        // iframe/svg 整体移除
        $this->assertStringNotContainsString('iframe', HtmlSanitizer::clean('<iframe src="//evil"></iframe>'));
        $this->assertStringNotContainsString('svg', HtmlSanitizer::clean('<svg onload="alert(1)"></svg>'));
    }

    // ---------- 上传白名单 ----------
    public function test_upload_rejects_non_media_files(): void
    {
        $svc = app(MediaService::class);
        // 伪造 php 文件（内容为纯文本，finfo 不会识别为图片）
        $this->expectException(UploadRejectedException::class);
        $php = UploadedFile::fake()->createWithContent('shell.php', "<?php system(\$_GET['c']); ?>");
        $svc->upload($php, 'other', 1, 1);
    }

    public function test_upload_rejects_svg(): void
    {
        $svc = app(MediaService::class);
        $this->expectException(UploadRejectedException::class);
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $svc->upload($svg, 'other', 1, 1);
    }

    public function test_upload_accepts_real_png_and_renames_safely(): void
    {
        // 生成一张真实 1x1 PNG
        $tmp = tempnam(sys_get_temp_dir(), 'png') . '.png';
        $im = imagecreatetruecolor(1, 1);
        imagepng($im, $tmp);
        imagedestroy($im);

        $file = new UploadedFile($tmp, 'my photo.png', 'image/png', null, true);
        $media = app(MediaService::class)->upload($file, 'other', 1, 1);

        $this->assertSame('image/png', $media->mime);          // 真实探测，非客户端声明
        $this->assertMatchesRegularExpression('#^\d{8}/[0-9a-f]{16}\.png$#', $media->path); // 安全重命名
        $this->assertStringNotContainsString('my photo.png', $media->path);
        @unlink($tmp);
    }

    public function test_client_mime_spoof_is_ignored(): void
    {
        // 客户端谎称 png，实为 HTML → 应被拒
        $tmp = tempnam(sys_get_temp_dir(), 'html');
        file_put_contents($tmp, '<html><script>alert(1)</script></html>');
        $file = new UploadedFile($tmp, 'fake.png', 'image/png', null, true);
        $this->expectException(UploadRejectedException::class);
        try { app(MediaService::class)->upload($file, 'other', 1, 1); }
        finally { @unlink($tmp); }
    }
}
