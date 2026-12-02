<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\ApiToken;

/**
 * 开放 API 鉴权：Authorization: Bearer <token>
 * 命中后写入 auth 守卫，复用现有 User 权限/多租户逻辑。
 */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $raw = $request->bearerToken() ?: $request->header('X-Token') ?: $request->input('token');
        $token = ApiToken::verify($raw);

        if (!$token || !$token->user || $token->user->status !== 'active') {
            return response()->json(['code' => 401, 'msg' => '未授权或登录已失效', 'data' => null], 401);
        }

        $token->forceFill(['last_used_at' => now()])->saveQuietly();
        auth()->setUser($token->user);
        session(['current_company_id' => $token->user->is_super_admin ? 0 : $token->user->company_id]);

        return $next($request);
    }
}