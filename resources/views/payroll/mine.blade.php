@extends('layouts.app')
@section('title','我的工资条 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
 <div class="card" style="margin-bottom:14px;">
 <div class="label">我的收入统计</div>
 <div class="grid">
 <div class="stat"><div class="k" style="color:var(--green-700);">{{ number_format($summary['year_paid'],2) }}</div><div class="l">{{ now()->format('Y') }} 年已发</div></div>
 <div class="stat"><div class="k">{{ number_format($summary['total_paid'],2) }}</div><div class="l">累计已发</div></div>
 <div class="stat"><div class="k">{{ $summary['count'] }}</div><div class="l">已发薪月份</div></div>
 </div>
 <div class="muted" style="font-size:12px;margin-top:8px;">下方按月份列出你的每期工资明细，可逐月查看。</div>
 </div>
 @forelse($items as $it)
 <div class="card" style="margin-bottom:14px;">
  <div class="row">
  <div style="font-size:16px;font-weight:700;">{{ $it->period }} 工资条</div>
  <div class="pill {{ $it->status==='paid'?'pill-ok':'pill-warn' }}">{{ $it->status==='paid'?'已发放':'待发放' }}</div>
  </div>
  <div class="muted" style="font-size:13px;margin-top:4px;">
  本月应出勤 {{ (int)$it->days_expected }} 天 · 实际出勤 {{ (int)$it->days_actual }} 天
  @if(($it->days_expected - $it->days_actual) > 0) · 缺勤/未打卡 {{ (int)($it->days_expected - $it->days_actual) }} 天 @endif
  @if($it->full_attendance)<span class="pill pill-ok" style="margin-left:6px;">满勤</span>@endif
  </div>
  @php $bd=$it->breakdown ?? []; $nonEmpDeduct=(float)($bd['non_employment_deduct'] ?? 0); @endphp
  <table class="list" style="margin-top:8px;">
  <tr><td>基本工资</td><td style="text-align:right;">{{ $it->base_wage }}</td></tr>
  <tr><td>满勤奖</td><td style="text-align:right;">{{ $it->attendance_bonus }}</td></tr>
  <tr><td>岗位补贴</td><td style="text-align:right;">{{ $it->post_allowance }}</td></tr>
  <tr><td>业绩提成</td><td style="text-align:right;">{{ $it->commission }}</td></tr>
  <tr><td>加班费</td><td style="text-align:right;">{{ $it->overtime_pay }}</td></tr>
  @if($nonEmpDeduct > 0)
  <tr><td>未出勤不计薪 <span class="muted" style="font-size:12px;">（{{ (int)$it->days_actual }}/{{ (int)$it->days_expected }} 天）</span></td><td style="text-align:right;color:var(--danger);">-{{ number_format($nonEmpDeduct,2) }}</td></tr>
  @endif
  @if($it->attendance_deduct > 0)
  <tr><td>考勤扣款 <span class="muted" style="font-size:12px;">（迟到{{ $bd['late_minutes'] ?? 0 }}分·早退{{ $bd['early_minutes'] ?? 0 }}分·旷工{{ $bd['absent_days'] ?? 0 }}天）</span></td><td style="text-align:right;color:var(--danger);">-{{ $it->attendance_deduct }}</td></tr>
  @endif
  @if($it->leave_deduct > 0)
  <tr><td>请假扣款 <span class="muted" style="font-size:12px;">（{{ $bd['leave_days'] ?? 0 }}天）</span></td><td style="text-align:right;color:var(--danger);">-{{ $it->leave_deduct }}</td></tr>
  @endif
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