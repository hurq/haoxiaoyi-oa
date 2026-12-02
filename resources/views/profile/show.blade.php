@extends('layouts.app')
@section('title','个人中心 · 好小蚁 OA')
@section('content')
<div class="card" style="margin-bottom:14px;">
    <div class="label">账户信息</div>
    <div class="muted" style="font-size:14px;">
        姓名：{{ $user->name }}　手机号：{{ $user->phone }}<br>
        最近登录：{{ optional($user->last_login_at)->format('Y-m-d H:i') ?: '—' }}（IP {{ $user->last_login_ip ?? '—' }}）
    </div>
</div>
<div class="card">
    <div class="label">修改登录密码</div>
    <form method="POST" action="{{ route('profile.password') }}">
        @csrf
        <div class="field"><label class="label">当前密码</label><input class="input" type="password" name="current_password" required></div>
        <div class="field"><label class="label">新密码（至少8位）</label><input class="input" type="password" name="password" required minlength="8"></div>
        <div class="field"><label class="label">确认新密码</label><input class="input" type="password" name="password_confirmation" required></div>
        @error('current_password')<div class="alert alert-error">{{ $message }}</div>@enderror
        @error('password')<div class="alert alert-error">{{ $message }}</div>@enderror
        <button class="btn">修改密码（修改后需重新登录）</button>
    </form>
</div>
@endsection