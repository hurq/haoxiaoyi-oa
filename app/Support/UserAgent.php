<?php

namespace App\Support;

/**
 * 轻量客户端识别（无外部依赖）：手机/平板/电脑、浏览器、操作系统。
 * 用于登录安全日志与异常登录判定。
 */
class UserAgent
{
    public static function parse(?string $ua): array
    {
        $ua = (string) $ua;
        $lower = strtolower($ua);

        $deviceType = 'desktop';
        if (preg_match('/(iphone|ipod|android|mobile|windows phone|blackberry)/i', $lower)) {
            $deviceType = str_contains($lower, 'ipad') || str_contains($lower, 'tablet') || str_contains($lower, 'android') && !str_contains($lower, 'mobile')
                ? 'tablet' : 'mobile';
        }
        if (str_contains($lower, 'ipad') || (str_contains($lower, 'android') && !str_contains($lower, 'mobile'))) {
            $deviceType = 'tablet';
        }

        $browser = 'unknown';
        if (str_contains($lower, 'edg')) $browser = 'Edge';
        elseif (str_contains($lower, 'micromessenger')) $browser = 'WeChat';
        elseif (str_contains($lower, 'qqbrowser')) $browser = 'QQ';
        elseif (str_contains($lower, 'opr') || str_contains($lower, 'opera')) $browser = 'Opera';
        elseif (str_contains($lower, 'chrome') || str_contains($lower, 'crios')) $browser = 'Chrome';
        elseif (str_contains($lower, 'firefox') || str_contains($lower, 'fxios')) $browser = 'Firefox';
        elseif (str_contains($lower, 'safari')) $browser = 'Safari';

        $os = 'unknown';
        if (str_contains($lower, 'windows')) $os = 'Windows';
        elseif (str_contains($lower, 'android')) $os = 'Android';
        elseif (str_contains($lower, 'iphone') || str_contains($lower, 'ipad')) $os = 'iOS';
        elseif (str_contains($lower, 'mac os') || str_contains($lower, 'macos')) $os = 'macOS';
        elseif (str_contains($lower, 'linux')) $os = 'Linux';

        return ['device_type' => $deviceType, 'browser' => $browser, 'os' => $os];
    }

    public static function fingerprint(?string $ua, ?string $ip): string
    {
        return substr(hash('sha256', strtolower((string) $ua) . '|' . self::ipSegment($ip)), 0, 32);
    }

    /** 取 IP 的前三段(/24)作为粗略网段，用于异地/异常判定 */
    public static function ipSegment(?string $ip): string
    {
        if (!$ip) {
            return 'unknown';
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            return $parts[0] . '.' . $parts[1] . '.' . $parts[2];
        }
        return substr($ip, 0, 16);
    }
}
