@extends('layouts.app')
@section('title','加班 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card" style="margin-bottom:14px;">
        <div class="label">发起加班申请</div>
        <form method="POST" action="{{ route('overtime.store') }}">
            @csrf
            <div class="field"><label class="label">日期</label><input class="input" type="date" name="work_date" value="{{ date('Y-m-d') }}" required></div>
            <div class="field"><label class="label">开始</label><input class="input" type="time" name="start_time" required></div>
            <div class="field"><label class="label">结束</label><input class="input" type="time" name="end_time" required></div>
            <div class="field"><label class="label">结算方式</label><select class="input" name="settlement">
                @if($payEnabled)<option value="pay">加班费(1.5/2/3倍)</option>@endif
                <option value="comp">调休</option>
            </select></div>
            <div class="field"><label class="label">事由</label><textarea class="input" name="reason" rows="2" required></textarea></div>
            <button class="btn" type="submit">提交审批</button>
        </form>
    </div>
    <div class="card">
        <div class="label">我的加班记录</div>
        <table class="list">
            <tr><th>日期</th><th>时长</th><th>结算</th><th>状态</th></tr>
            @forelse($rows as $o)
            <tr>
                <td>{{ $o->work_date->format('m-d') }}</td>
                <td>{{ $o->hours }}h</td>
                <td>{{ $o->settlement==='pay'?'加班费':'调休' }}</td>
                <td><span class="pill {{ $o->status==='approved'?'pill-ok':($o->status==='pending'?'pill-warn':'pill-bad') }}">{{ ['pending'=>'待审批','approved'=>'已通过','rejected'=>'已驳回'][$o->status] }}</span></td>
            </tr>
            @empty
            <tr><td colspan="4" class="muted center">暂无</td></tr>
            @endforelse
        </table>
    </div>
</div>
@endsection
