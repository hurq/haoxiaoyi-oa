@extends('layouts.app')
@section('title','补卡 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card" style="margin-bottom:14px;">
        <div class="label">发起补卡申请</div>
        <form method="POST" action="{{ route('patch.store') }}">
            @csrf
            <div class="field"><label class="label">日期</label><input class="input" type="date" name="work_date" value="{{ date('Y-m-d') }}" required></div>
            <div class="field"><label class="label">类型</label><select class="input" name="type"><option value="in">上班卡</option><option value="out">下班卡</option></select></div>
            <div class="field"><label class="label">补卡时间</label><input class="input" type="time" name="time" required></div>
            <div class="field"><label class="label">事由</label><textarea class="input" name="reason" rows="2" required placeholder="如：外出拜访客户未打卡"></textarea></div>
            <button class="btn" type="submit">提交审批</button>
        </form>
    </div>

    <div class="card">
        <div class="label">我的补卡记录</div>
        <table class="list">
            <tr><th>日期</th><th>类型</th><th>时间</th><th>状态</th></tr>
            @forelse($patches as $p)
            <tr>
                <td>{{ $p->work_date->format('m-d') }}</td>
                <td>{{ $p->type==='in'?'上班':'下班' }}</td>
                <td>{{ $p->time }}</td>
                <td><span class="pill {{ $p->status==='approved'?'pill-ok':($p->status==='pending'?'pill-warn':'pill-bad') }}">{{ ['pending'=>'待审批','approved'=>'已通过','rejected'=>'已驳回'][$p->status] }}</span></td>
            </tr>
            @empty
            <tr><td colspan="4" class="muted center">暂无</td></tr>
            @endforelse
        </table>
    </div>
</div>
@endsection
