<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * 附件上传：按公司设置自动切本地/OSS（S3兼容：阿里云/腾讯云/华为云/七牛S3网关）。
 * 安全：以服务端真实探测(finfo)的 MIME 为准，仅放行常见图片与 PDF，并用探测结果重新生成安全扩展名，
 *       绝不信任客户端提供的扩展名/Content-Type，避免上传 HTML/SVG/PHP 等造成的存储型 XSS 或 RCE。
 */
class MediaService
{
    /** 允许的 真实MIME => 安全扩展名 */
    private const ALLOW = [
        'image/jpeg' => 'jpg',
        'image/pjpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/bmp' => 'bmp',
        'image/vnd.microsoft.icon' => 'ico',
        'application/pdf' => 'pdf',
    ];

    public function upload(UploadedFile $file, string $usage = 'other', ?int $companyId = null, ?int $userId = null): Media
    {
        $cid = $companyId ?: ($userId ? optional(User::find($userId))->company_id : current_company_id());
        $s = $cid ? CompanySetting::withoutGlobalScopes()->where('company_id', $cid)->first() : null;

        $wantS3 = $s && $s->storage_driver === 's3'
            && class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class)
            && !empty($s->storage_config['bucket']) && !empty($s->storage_config['key']);

        // —— 真实类型探测（服务端，不信任客户端）——
        $absPath = $file->getRealPath();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = (string) ($absPath ? @$finfo->file($absPath) : '');
        if (!isset(self::ALLOW[$realMime])) {
            // SVG / HTML / PHP / 伪装的 Content-Type 一律拒绝
            throw new UploadRejectedException('仅支持 JPG / PNG / WebP / GIF / BMP / ICO 图片与 PDF 文件');
        }
        $ext = self::ALLOW[$realMime];
        $name = date('Ymd') . '/' . bin2hex(random_bytes(8)) . '.' . $ext;

        // 展示名：去路径、去控制字符，限长
        $display = preg_replace('/[\x00-\x1F\x7F]/u', '', (string) $file->getClientOriginalName());
        $display = mb_substr(basename($display), 0, 120) ?: ($name);

        $disk = 'public';
        if ($wantS3) {
            try {
                $cfg = $s->storage_config;
                config([
                    'filesystems.disks.s3.key' => $cfg['key'],
                    'filesystems.disks.s3.secret' => $cfg['secret'] ?? null,
                    'filesystems.disks.s3.region' => $cfg['region'] ?? 'us-east-1',
                    'filesystems.disks.s3.bucket' => $cfg['bucket'],
                    'filesystems.disks.s3.endpoint' => $cfg['endpoint'] ?? null,
                    'filesystems.disks.s3.url' => $cfg['domain'] ?? null,
                    'filesystems.disks.s3.use_path_style_endpoint' => (bool) ($cfg['path_style'] ?? false),
                ]);
                app('filesystem')->forgetDisk('s3');
                Storage::disk('s3')->putFile(dirname($name), new \Illuminate\Http\File(['path' => $absPath, 'name' => basename($name)]));
                $disk = 's3';
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('s3_upload_fallback: ' . $e->getMessage());
                Storage::disk('public')->put($name, file_get_contents($absPath));
                $disk = 'public';
            }
        } else {
            Storage::disk('public')->put($name, file_get_contents($absPath));
        }

        return Media::create([
            'company_id' => $cid,
            'user_id' => $userId,
            'name' => $display,
            'path' => $name,
            'disk' => $disk,
            'mime' => $realMime,
            'size' => $file->getSize(),
            'usage' => $usage,
        ]);
    }
}
