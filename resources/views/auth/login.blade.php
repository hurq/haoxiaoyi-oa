@extends('layouts.app')
@section('title', '登录 · 好小蚁科技 OA')
@section('content')
<style>
  .login-wrap { min-height:100vh; display:flex; align-items:center; justify-content:center;
    background: {{ !empty($brand['login_bg_path']) ? "url('".$brand['login_bg_path']."') center/cover no-repeat" : "linear-gradient(160deg,#0e3a66 0%,#1677ff 55%,#69b1ff 100%)" }};
    padding:24px; }
  .login-wrap.has-img::before { content:""; position:fixed; inset:0; background:rgba(0,0,0,.35); }
  .login-card { width:100%; max-width:400px; position:relative; z-index:1; }
  .login-brand { text-align:center; margin-bottom:26px; color:#fff; }
  .login-brand .mark { width:76px;height:76px;border-radius:20px;background:#fff;color:var(--green-700);display:inline-flex;align-items:center;justify-content:center;font-size:38px;font-weight:800;box-shadow:0 8px 24px rgba(0,0,0,.18);overflow:hidden; }
  .login-brand .mark img { width:100%; height:100%; object-fit:cover; }
  .login-brand h1 { font-size:26px; margin:16px 0 4px; font-weight:800; letter-spacing:1px; }
  .login-brand p { margin:0; opacity:.85; font-size:14px; }
  .login-card .card { padding:26px 24px; border-radius:16px; box-shadow:0 12px 40px rgba(0,0,0,.22); background:#fff; }
  .login-card .input { padding:13px 14px; font-size:16px; border-radius:12px; }
  .login-card .btn { padding:13px; font-size:16px; border-radius:12px; }
  .login-foot { text-align:center; margin-top:18px; color:rgba(255,255,255,.9); font-size:12px; }
  .login-foot a { color:#fff; text-decoration:underline; }
  .site-top { position:fixed; top:16px; right:20px; z-index:5; display:flex; gap:10px; align-items:center; }
  .site-top a { font-size:14px; }
  .site-top .reg { background:#fff; color:var(--green-700); border-radius:10px; padding:8px 18px; font-weight:700; box-shadow:0 6px 18px rgba(0,0,0,.18); }
  .site-top .home { color:#fff; opacity:.92; }
</style>
<div class="site-top">
  <a class="home" href="{{ route('home') }}">← 返回官网</a>
  <a class="reg" href="{{ route('register') }}">免费注册</a>
</div>
<div class="login-wrap {{ !empty($brand['login_bg_path']) ? 'has-img' : '' }}">
    <div class="login-card">
        <div class="login-brand">
            <span class="mark">@if(!empty($brand['logo_path']))<img src="{{ $brand['logo_path'] }}">@else 蚁 @endif</span>
            <h1>{{ $brand['site_name'] ?? '好小蚁科技 OA' }}</h1>
            <p>考勤 · 请假 · 薪资 · 备用金 一体化</p>
        </div>
        <div class="card">
            @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            @if(session('warning'))<div class="alert alert-warn">{{ session('warning') }}</div>@endif
            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <div class="field">
                    <label class="label">手机号</label>
                    <input class="input" name="phone" inputmode="numeric" autocomplete="username"
                           placeholder="请输入手机号" value="{{ old('phone') }}" maxlength="11" required>
                    @error('phone')<div class="muted" style="color:var(--danger);font-size:13px;margin-top:6px;">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label class="label">密码</label>
                    <input class="input" name="password" type="password" autocomplete="current-password"
                           placeholder="请输入密码" required>
                    @error('password')<div class="muted" style="color:var(--danger);font-size:13px;margin-top:6px;">{{ $message }}</div>@enderror
                </div>
                <button class="btn" type="submit">登 录</button>
            </form>
            <div class="center muted" style="font-size:13.5px;margin-top:14px;">还没有账户？ <a href="{{ route('register') }}" style="font-weight:700;">免费注册，立即开通企业 OA →</a></div>
        </div>
        <div class="login-foot">
            @if(!empty($brand['copyright'])){{ $brand['copyright'] }}@endif
            @if(!empty($brand['icp_number'])) · {{ $brand['icp_number'] }}@endif
        </div>
    </div>
</div>
@endsection
