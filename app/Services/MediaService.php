<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * 附件上传：按公司设置自动切本地/OSS（S3兼容：阿里云/腾讯云/华为云/七牛S3网关）。
 * 统一入图片库 media，返回可预览 URL。
 */
class MediaService
{
    public function upload(UploadedFile $file, string $usage = 'other', ?int $companyId = null, ?int $userId = null): Media
    {
        $cid = $companyId ?: ($userId ? optional(User::find($userId))->company_id : current_company_id());
        $s = $cid ? CompanySetting::withoutGlobalScopes()->where('company_id', $cid)->first() : null;

        $wantS3 = $s && $s->storage_driver === 's3'
            && class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class)
            && !empty($s->storage_config['bucket']) && !empty($s->storage_config['key']);

        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $name = date('Ymd') . '/' . bin2hex(random_bytes(8)) . '.' . $ext;
        $absPath = $file->getRealPath();          // 本地临时绝对路径，可重复读取
        $mimeGuess = $file->getClientMimeType();

        $disk = 'public';
        if ($wantS3) {
            try {
                // 用当前公司配置临时覆盖 s3 disk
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
                // 云存储失败 → 自动回退本地，保证上传不阻断业务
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
            'name' => $file->getClientOriginalName(),
            'path' => $name,
            'disk' => $disk,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'usage' => $usage,
        ]);
    }
}