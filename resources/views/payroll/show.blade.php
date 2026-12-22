@extends('layouts.app')
@section('title','工资条 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
 <div class="card" style="margin-bottom:14px;">
 <div class="row">
 <div>
 <div style="font-size:17px;font-weight:700;">{{ $run->period }} 工资表</div>
  <div class="muted" style="font-size:13px;">共 {{ $run->employee_count }} 人 · 应发 {{ $run->total_gross }} · 实发 {{ $run->total_net }}</div>
  <div class="muted" style="font-size:12px;margin-top:4px;">状态：{{ ['draft'=>'草稿 = 核算中，可反复重算','confirmed'=>'已确认 = 锁定待发，金额不再变动','paid'=>'已发放 = 工资已发出'][$run->status] ?? $run->status }}</div>
  </div>
    @if($run->status==='draft')
    <div class="row" style="gap:8px;">
    <form method="POST" action="{{ route('payroll.run.full',$run->id) }}" onsubmit="return confirm('将本批所有人按全勤（应出勤天数）计薪，用于没打卡的月份。确认？');">@csrf<button class="btn btn-ghost" style="width:auto;padding:8px 14px;">全员按全勤核算</button></form>
    <form method="POST" action="{{ route('payroll.confirm',$run->id) }}">@csrf<button class="btn" style="width:auto;padding:8px 16px;">确认锁定</button></form>
    </div>
    @elseif($run->status==='confirmed')
   <div class="row" style="gap:8px;">
   <form method="POST" action="{{ route('payroll.payall',$run->id) }}" onsubmit="return confirm('确认将本批全部员工标记为已发放？无需上传凭证。');">@csrf<button class="btn" style="width:auto;padding:8px 16px;background:var(--green-700,#15803d);">一键发放全部</button></form>
   <form method="POST" action="{{ route('payroll.unconfirm',$run->id) }}" onsubmit="return confirm('解锁后可重新核算，确认解锁？');">@csrf<button class="btn btn-ghost" style="width:auto;padding:8px 16px;">解锁</button></form>
   </div>
   @endif
 </div>
 </div>

  <div class="card">
  <table class="list">
  <tr><th>员工</th><th>应出勤</th><th>实出勤</th><th>应发</th><th>五险个人</th><th>五险单位*</th><th>个税</th><th>实发</th><th>状态/发放</th></tr>
  @forelse($items as $it)
  @php $bd=$it->breakdown ?? []; $nonEmpDeduct=(float)($bd['non_employment_deduct'] ?? 0); @endphp
  <tr>
  <td>
    {{ optional($it->employee)->name }}
    @if($it->full_attendance)<span class="pill pill-ok" style="margin-left:4px;">满勤</span>@endif
    <details style="margin-top:4px;">
      <summary style="cursor:pointer;font-size:12px;color:var(--brand,#1677ff);">工资明细</summary>
      <div style="font-size:12px;line-height:1.9;color:var(--muted,#666);padding:4px 0 0 4px;border-left:2px solid #eee;margin-top:4px;">
        基本工资 {{ $it->base_wage }}<br>
        满勤奖 {{ $it->attendance_bonus }} ｜ 岗位补贴 {{ $it->post_allowance }} ｜ 提成 {{ $it->commission }}<br>
        加班费 {{ $it->overtime_pay }}<br>
        @if($nonEmpDeduct>0)未出勤不计薪 -{{ number_format($nonEmpDeduct,2) }}（{{ (int)$it->days_actual }}/{{ (int)$it->days_expected }}天）<br>@endif
        @if($it->attendance_deduct>0)考勤扣款 -{{ $it->attendance_deduct }}（迟到{{ $bd['late_minutes'] ?? 0 }}分·早退{{ $bd['early_minutes'] ?? 0 }}分·旷工{{ $bd['absent_days'] ?? 0 }}天）<br>@endif
        @if($it->leave_deduct>0)请假扣款 -{{ $it->leave_deduct }}（{{ $bd['leave_days'] ?? 0 }}天）<br>@endif
        应发合计 {{ $it->gross }} ｜ 五险个人 -{{ $it->social_personal }} ｜ 个税 -{{ $it->tax }}
      </div>
    </details>
  </td>
   <td>{{ (int)$it->days_expected }}</td>
    <td style="white-space:nowrap;">
       {{ (int)$it->days_actual }}
       @if($it->manual_days!==null)<span class="pill pill-warn" style="font-size:11px;margin-left:2px;">天手动</span>@endif
       @if($it->manual_base!==null)<span class="pill pill-warn" style="font-size:11px;margin-left:2px;">薪手动</span>@endif
       @if(($it->days_expected-$it->days_actual)>0 && $it->manual_days===null)<div class="muted" style="font-size:11px;">缺{{ (int)($it->days_expected-$it->days_actual) }}</div>@endif
      @if($it->manual_net!==null)<div class="pill pill-warn" style="font-size:11px;margin:2px 0;">录入实发 {{ (float)$it->manual_net }}</div>@endif
      @if($run->status==='draft')
      <form method="POST" action="{{ route('payroll.item.days',$it->id) }}" style="margin-top:4px;">@csrf
        <input class="input" type="number" name="base" step="1" min="0" value="{{ $it->manual_base!==null ? (float)$it->manual_base : '' }}" placeholder="{{ (float)$it->base_wage }}" title="当月底薪，留空=用薪资结构" style="width:64px;padding:3px 6px;font-size:12px;">
        <input class="input" type="number" name="days" step="0.5" min="0" max="31" value="{{ $it->manual_days!==null ? (float)$it->manual_days : '' }}" placeholder="{{ (int)$it->days_actual }}" title="计薪天数，留空=按打卡" style="width:48px;padding:3px 6px;font-size:12px;">
        <input class="input" type="number" name="net" step="0.01" min="0" value="{{ $it->manual_net!==null ? (float)$it->manual_net : '' }}" placeholder="实发" title="直接录入实发金额，覆盖计算" style="width:74px;padding:3px 6px;font-size:12px;">
        <button class="btn" style="width:auto;padding:3px 8px;font-size:12px;">核算</button>
      </form>
      <div class="muted" style="font-size:11px;">底薪 / 天数 / 实发；填实发即按录入数覆盖</div>
      @endif
    </td>
  <td>{{ $it->gross }}</td>
  <td>{{ $it->social_personal }}</td>
  <td class="muted">{{ $it->social_company }}</td>
  <td>{{ $it->tax }}</td>
  <td style="font-weight:700;color:var(--green-700);">{{ $it->net }}</td>
  <td>
  <span class="pill {{ $it->status==='paid'?'pill-ok':($it->status==='confirmed'?'pill-warn':'pill-mut') }}">{{ ['draft'=>'草稿','confirmed'=>'待发','paid'=>'已发放'][$it->status] }}</span>
  @can('payroll.manage')
  @if($it->status!=='paid')
  <form method="POST" action="{{ route('payroll.pay',$it->id) }}" enctype="multipart/form-data" style="margin-top:6px;">
  @csrf
  <button class="btn" style="width:auto;padding:4px 10px;font-size:12px;">标记已发</button>
  <input type="file" name="receipt" accept="image/*,application/pdf" style="font-size:11px;margin-top:4px;max-width:170px;">
  <div class="muted" style="font-size:11px;">回单可选，不传也可直接发放</div>
  </form>
  @else
  @if($it->receipt_path)<a class="tag" href="{{ $it->receipt_path }}" target="_blank">查看回单</a>@endif
  @endif
  @endcan
  </td>
  </tr>
  @empty
  <tr><td colspan="9" class="muted center">无数据</td></tr>
  @endforelse
  </table>
  <div class="muted" style="font-size:12px;margin-top:10px;">* 五险单位部分仅管理后台可见，员工工资条不显示。应出勤按公司排班（大小周/单双休）自动统计。<br>调薪/没打卡处理：在每人「实出勤」下的输入框填<b>当月底薪</b>与<b>计薪天数</b>点「核算」——例如上月底薪 3500、本月 3800，各自填对应值即可；留空表示用薪资结构底薪/按打卡自动算。填过显示「薪手动」「天手动」标签。也可用上方「全员按全勤核算」一键处理没打卡的月份。</div>
  </div>
</div>
@endsection