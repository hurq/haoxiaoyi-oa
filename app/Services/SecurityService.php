<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\LoginLog;
use App\Models\UserDevice;
use App\Support\UserAgent;

/**
 * 登录安全服务：手机+密码登录、连续失败锁定、客户端识别、异常登录(新设备/异地)检测、审计日志。
 */
class SecurityService
{
    public const MAX_FAILED = 5;
    public const LOCK_MINUTES = 15;

    public function attempt(string $phone, string $password, Request $request): array
    {
        $ua = UserAgent::parse($request->userAgent());
        $ip = $request->ip();
        $fingerprint = UserAgent::fingerprint($request->userAgent(), $ip);

        // 登录检索必须忽略租户全局作用域（此时尚无租户上下文）
        $user = User::withoutGlobalScopes()
            ->where('phone', $phone)
            ->where('status', '!=', 'closed')
            ->orderBy('id')
            ->first();

        if (!$user) {
            $this->log($request, $ua, $ip, $phone, false, 'user_not_found', false, null, null, null);
            return ['ok' => false, 'message' => '手机号或密码错误'];
        }

        // 停用账户（离职关账）直接拒绝
        if ($user->status === 'disabled') {
            $this->log($request, $ua, $ip, $phone, false, 'disabled', false, null, $user->company_id, $user->id);
            return ['ok' => false, 'message' => '账户已停用，请联系管理员'];
        }

        // 锁定判定
        if ($user->status === 'locked' || ($user->locked_until && $user->locked_until->isFuture())) {
            $this->log($request, $ua, $ip, $phone, false, 'locked', false, null, $user->company_id, $user->id);
            return [
                'ok' => false,
                'locked' => true,
                'message' => '账户已锁定，请于 ' . $user->locked_until->format('H:i') . ' 后重试或联系管理员',
            ];
        }

        if (!Hash::check($password, $user->password)) {
            $user->failed_login_count = $user->failed_login_count + 1;
            $reason = 'wrong_password';
            if ($user->failed_login_count >= self::MAX_FAILED) {
                $user->locked_until = now()->addMinutes(self::LOCK_MINUTES);
                $user->status = 'locked';
                $reason = 'locked_after_failures';
            }
            $user->save();

            $anomalous = $reason === 'locked_after_failures';
            $this->log($request, $ua, $ip, $phone, false, $reason, $anomalous,
                $anomalous ? '连续失败' . self::MAX_FAILED . '次，触发爆破锁定' : '密码错误', $user->company_id, $user->id);

            if ($anomalous) {
                return ['ok' => false, 'locked' => true, 'message' => '连续密码错误过多，账户已临时锁定'];
            }
            return ['ok' => false, 'message' => '手机号或密码错误'];
        }

        // —— 成功登录 ——
        $anomalyReasons = [];

        $hadPriorLogin = LoginLog::withoutGlobalScopes()->where('user_id', $user->id)
            ->where('success', true)->exists();

        $device = UserDevice::withoutGlobalScopes()->where('user_id', $user->id)
            ->where('fingerprint', $fingerprint)->first();
        if (!$device) {
            $device = UserDevice::withoutGlobalScopes()->create([
                'user_id' => $user->id,
                'fingerprint' => $fingerprint,
                'device_type' => $ua['device_type'],
                'first_seen_at' => now(),
                'last_seen_at' => now(),
                'trusted' => false,
                'hit_count' => 1,
            ]);
            // 首次使用该账户登录 = 建立基线，不报警；已有登录历史后再出现新设备才提示
            if ($hadPriorLogin) {
                $anomalyReasons[] = '新设备登录';
            }
        } else {
            $device->last_seen_at = now();
            $device->hit_count = $device->hit_count + 1;
            if (!$device->trusted && $device->hit_count >= 2) {
                $device->trusted = true; // 用过两次即视为常用设备，不再打扰
            }
            $device->save();
        }

        // 异地/换网容易误报（公司内网+4G来回切），此处不再作为异常；仅在"有历史 + 从未见过的设备"时提示。
        // 若该设备已在 user_devices 出现（即便不同网段），视为可信不再报。

        $user->failed_login_count = 0;
        $user->locked_until = null;
        if ($user->status === 'locked') {
            $user->status = 'active';
        }
        $user->last_login_at = now();
        $user->last_login_ip = $ip;
        $user->save();

        set_current_company($user->company_id);
        auth()->login($user);

        $anomalous = $anomalyReasons !== [];
        $this->log($request, $ua, $ip, $phone, true, null, $anomalous, $anomalous ? implode('；', $anomalyReasons) : null, $user->company_id, $user->id);

        if ($anomalous) {
            app(NotificationService::class)->toUser(
                $user, 'login_anomaly', '账号异常登录提醒',
                '您的账号于 ' . now()->format('m-d H:i') . ' 出现' . implode('；', $anomalyReasons)
                . '（IP ' . $ip . '）。如非本人操作，请立即修改密码。',
                '/security'
            );
        }

        return ['ok' => true, 'anomalous' => $anomalous, 'anomaly_reasons' => $anomalyReasons, 'user' => $user];
    }

    public function logout(Request $request): void
    {
        set_current_company(null);
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function log(Request $request, array $ua, ?string $ip, string $identifier, bool $success, ?string $failReason, bool $anomalous, ?string $anomalyReason, ?int $companyId, ?int $userId = null): void
    {
        LoginLog::withoutGlobalScopes()->create([
            'company_id' => $companyId,
            'user_id' => $userId,
            'identifier' => $identifier,
            'success' => $success,
            'fail_reason' => $failReason,
            'ip' => $ip,
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'device_type' => $ua['device_type'],
            'browser' => $ua['browser'],
            'os' => $ua['os'],
            'is_anomalous' => $anomalous,
            'anomaly_reason' => $anomalyReason,
        ]);
    }
}
