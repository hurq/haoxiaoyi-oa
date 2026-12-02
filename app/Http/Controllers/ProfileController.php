<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:32', 'confirmed'],
        ], [], ['current_password' => '当前密码', 'password' => '新密码']);

        $user = $request->user();
        if (!Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => '当前密码不正确']);
        }
        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => '新密码不能与当前密码相同']);
        }

        $user->update([
            'password' => $data['password'],
            'password_changed_at' => now(),
        ]);
        \App\Support\Audit::record($user, 'user.change_password', 'user', $user->id, [], $request->ip());

        // 改密后重置登录态，要求重新登录
        app(\App\Services\SecurityService::class)->logout($request);
        return redirect()->route('login')->with('status', '密码已修改，请使用新密码重新登录');
    }
}