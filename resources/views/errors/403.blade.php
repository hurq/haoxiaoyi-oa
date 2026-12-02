@extends('layouts.app')
@section('title', '权限不足 · 好小蚁 OA')
@section('content')
@php
    $msg = $exception->getMessage() ?? '';
    $needed = null;
    if (preg_match('/无权限：(.+)/u', $msg, $m)) { $needed = trim($m[1]); }
@endphp
<div class="wrap" style="max-width:520px;margin:40px auto;">
    <div class="card center">
        <div style="font-size:46px;">🔒</div>
        <div style="font-size:19px;font-weight:800;margin:10px 0 6px;">权限不足</div>
        <div class="muted" style="margin-bottom:14px;">
            @if($needed)
                您当前角色没有「<b>{{ $needed }}</b>」权限，无法访问此功能。
            @else
                您当前角色没有访问此功能的权限。
            @endif
        </div>
        @auth
        <div class="muted" style="font-size:13px;background:var(--green-50);border:1px solid var(--green-100);border-radius:10px;padding:10px 12px;text-align:left;margin-bottom:16px;">
            开通方式：请让公司管理员进入 <a href="{{ route('roles.index') }}">系统管理 → 角色权限</a>，
            在对应角色上勾选该权限并保存，即可立即生效。
        </div>
        <div class="grid" style="gap:10px;">
            <a class="btn btn-ghost" href="{{ url()->previous() ?: url('/') }}">← 返回上页</a>
            <a class="btn" href="{{ route('dashboard') }}">回到工作台</a>
        </div>
        @else
        <a class="btn" href="{{ route('login') }}">重新登录</a>
        @endauth
    </div>
</div>
@endsection