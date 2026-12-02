@extends('layouts.app')
@section('title','安全监控 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="grid" style="margin-bottom:14px;">
        <div class="stat"><div class="k" style="color:var(--danger);">{{ $anomalyCount }}</div><div class="l">异常登录</div></div>
        <div class="stat"><div class="k">{{ $failCount }}</div><div class="l">登录失败</div></div>
    </div>

    <div class="card" style="margin-bottom:14px;">
        <div class="label">账户状态</div>
        <table class="list">
            <tr><th>姓名</th><th>手机号</th><th>状态</th><th>失败/锁定</th><th></th></tr>
            @foreach($users as $u)
            <tr>
                <td>{{ $u->name }}</td><td class="muted">{{ $u->phone }}</td>
                <td><span class="pill {{ $u->status==='active'?'pill-ok':($u->status==='locked'?'pill-bad':'pill-mut') }}">{{ ['active'=>'正常','locked'=>'锁定','disabled'=>'禁用'][$u->status] }}</span></td>
                <td class="muted">{{ $u->failed_login_count }}{{ $u->locked_until?' / 至'.$u->locked_until->format('m-d H:i'):'' }}</td>
                <td>
                    @if($u->status!=='active')
                    <form method="POST" action="{{ route('security.unlock',$u->id) }}" style="display:inline;">@csrf<button class="btn btn-ghost" style="width:auto;padding:3px 8px;font-size:12px;">解锁</button></form>
                    @endif
                </td>
            </tr>
            @endforeach
        </table>
    </div>

    <div class="card">
        <div class="label">登录日志
            <a class="tag" href="{{ route('security.index') }}">全部</a>
            <a class="tag" href="{{ route('security.index',['anomalous'=>1]) }}">异常</a>
            <a class="tag" href="{{ route('security.index',['anomalous'=>0]) }}">失败</a>
        </div>
        <table class="list">
            <tr><th>时间</th><th>手机号</th><th>结果</th><th>客户端</th><th>IP</th><th>异常</th></tr>
            @forelse($logs as $g)
            <tr>
                <td class="muted" style="font-size:12px;">{{ $g->created_at->format('m-d H:i') }}</td>
                <td>{{ $g->identifier }}</td>
                <td><span class="pill {{ $g->success?'pill-ok':'pill-bad' }}">{{ $g->success?'成功':($g->fail_reason ?? '失败') }}</span></td>
                <td class="muted">{{ $g->device_type }}/{{ $g->browser }}/{{ $g->os }}</td>
                <td class="muted">{{ $g->ip }}</td>
                <td>{{ $g->is_anomalous? ('<span class="pill pill-warn">'.$g->anomaly_reason.'</span>') : '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="muted center">无记录</td></tr>
            @endforelse
        </table>
    </div>
</div>
@endsection