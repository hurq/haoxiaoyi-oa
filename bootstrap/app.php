<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'permission' => \App\Http\Middleware\EnsurePermission::class,
            'auth.api' => \App\Http\Middleware\AuthenticateApiToken::class,
        ]);
        // API 路由不套 session/csrf，保持无状态
        $middleware->api(prepend: []);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // CSRF 令牌过期/会话失效：不再展示 419 页，直接回登录页并提示
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['code' => 419, 'msg' => '登录状态已过期，请重新登录', 'data' => null], 419);
            }
            return redirect()->route('login')->with('warning', '页面已过期或登录状态失效，请重新登录后再试');
        });

        // 上传被安全策略拒绝（非白名单类型）→ 友好提示
        $exceptions->render(function (\App\Services\UploadRejectedException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['code' => 4007, 'msg' => $e->getMessage(), 'data' => null], 200);
            }
            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        });

        // 统一 API 错误响应体
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['code' => 422, 'msg' => '参数校验失败', 'data' => ['errors' => $e->errors()]], 422);
            }
            return null;
        });
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*')) {
                $msg = $e->getMessage() ?: ($e->getStatusCode() === 403 ? '无权限' : '请求错误');
                return response()->json(['code' => $e->getStatusCode(), 'msg' => $msg, 'data' => null], $e->getStatusCode());
            }
            return null;
        });
    })->create();
