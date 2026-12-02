<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SecurityService;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function __construct(private SecurityService $security)
    {
    }

    public function show()
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^1[3-9]\d{9}$/'],
            'password' => ['required', 'string'],
        ], [], ['phone' => '手机号', 'password' => '密码']);

        $result = $this->security->attempt($data['phone'], $data['password'], $request);

        if (!$result['ok']) {
            // 保留输入手机号，方便重试
            return back()->withInput(['phone' => $data['phone']])->withErrors(['phone' => $result['message']]);
        }

        $request->session()->regenerate();

        if (!empty($result['anomalous'])) {
            $request->session()->flash('warning', '检测到异常登录：' . implode('；', $result['anomaly_reasons']) . '。如非本人操作请及时修改密码。');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        $this->security->logout($request);
        return redirect()->route('login')->with('status', '已安全退出');
    }
}
