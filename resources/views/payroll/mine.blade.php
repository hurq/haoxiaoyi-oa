@extends('layouts.app')
@section('title','我的工资条 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    @forelse($items as $it)
    <div class="card" style="margin-bottom:14px;">
        <div class="row">
            <div style="font-size:16px;font-weight:700;">{{ $it->period }} 工资条</div>
            <div class="pill {{ $it->status==='paid'?'pill-ok':'pill-warn' }}">{{ $it->status==='paid'?'已发放':'待发放' }}</div>
        </div>
        <table class="list" style="margin-top:8px;">
            <tr><td>基本工资</td><td style="text-align:right;">{{ $it->base_wage }}</td></tr>
            <tr><td>满勤奖</td><td style="text-align:right;">{{ $it->attendance_bonus }}</td></tr>
            <tr><td>岗位补贴</td><td style="text-align:right;">{{ $it->post_allowance }}</td></tr>
            <tr><td>业绩提成</td><td style="text-align:right;">{{ $it->commission }}</td></tr>
            <tr><td>加班费</td><td style="text-align:right;">{{ $it->overtime_pay }}</td></tr>
            <tr><td>考勤扣款</td><td style="text-align:right;color:var(--danger);">-{{ $it->attendance_deduct }}</td></tr>
            <tr><td>请假扣款</td><td style="text-align:right;color:var(--danger);">-{{ $it->leave_deduct }}</td></tr>
            <tr><td><b>应发合计</b></td><td style="text-align:right;"><b>{{ $it->gross }}</b></td></tr>
            <tr><td>五险个人</td><td style="text-align:right;color:var(--danger);">-{{ $it->social_personal }}</td></tr>
            <tr><td>个人所得税</td><td style="text-align:right;color:var(--danger);">-{{ $it->tax }}</td></tr>
            <tr><td style="font-size:16px;"><b>实发工资</b></td><td style="text-align:right;font-size:18px;font-weight:800;color:var(--green-700);">{{ $it->net }}</td></tr>
        </table>
    </div>
    @empty
    <div class="card muted center">暂无已确认的工资条</div>
    @endforelse
</div>
@endsection