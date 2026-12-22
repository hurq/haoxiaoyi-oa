@extends('layouts.app')
@section('title','薪资 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
 @can('payroll.manage')
 <div class="card" style="margin-bottom:14px;">
 <div class="label">生成月度工资条</div>
 <form method="POST" action="{{ route('payroll.generate') }}" class="row">
 @csrf
 <input class="input" type="month" name="period" value="{{ now()->format('Y-m') }}" style="width:170px;" required>
 <button class="btn" style="width:auto;padding:10px 18px;margin-left:8px;">生成核算</button>
 </form>
 <div style="margin-top:10px;"><a class="tag" href="{{ route('payroll.structures') }}">维护薪资结构</a></div>
 </div>
 @endcan

 @can('payroll.manage')
 <div class="card" style="margin-bottom:14px;">
 <div class="label">发放统计</div>
 <div class="grid" style="margin-bottom:12px;">
 <div class="stat"><div class="k" style="color:var(--green-700);">{{ number_format($stats['month_paid'],2) }}</div><div class="l">本月已发放</div></div>
 <div class="stat"><div class="k">{{ number_format($stats['year_paid'],2) }}</div><div class="l">今年已发放</div></div>
 <div class="stat"><div class="k">{{ number_format($stats['total_paid'],2) }}</div><div class="l">累计已发放(实发)</div></div>
 <div class="stat"><div class="k muted">{{ number_format($stats['total_gross'],2) }}</div><div class="l">累计应发</div></div>
 </div>
 <table class="list">
 <tr><th>月份</th><th>发放人数</th><th>应发</th><th>实发</th><th>个税</th><th>五险个人</th></tr>
 @forelse($stats['monthly'] as $m)
 <tr>
 <td><a href="{{ route('payroll.show', optional($runs->firstWhere('period',$m->period))->id) }}">{{ $m->period }}</a></td>
 <td>{{ $m->c }}</td>
 <td>{{ number_format((float)$m->gross,2) }}</td>
 <td style="font-weight:700;color:var(--green-700);">{{ number_format((float)$m->net,2) }}</td>
 <td class="muted">{{ number_format((float)$m->tax,2) }}</td>
 <td class="muted">{{ number_format((float)$m->social_personal,2) }}</td>
 </tr>
 @empty
 <tr><td colspan="6" class="muted center">暂无发放记录</td></tr>
 @endforelse
 </table>
 </div>
 @endcan

 <div class="card">
 <div class="label">核算批次</div>
 <table class="list">
 <tr><th>月份</th><th>人数</th><th>应发合计</th><th>实发合计</th><th>状态</th></tr>
 @forelse($runs as $r)
 <tr>
 <td><a href="{{ route('payroll.show',$r->id) }}">{{ $r->period }}</a></td>
 <td>{{ $r->employee_count }}</td>
 <td>{{ $r->total_gross }}</td>
 <td>{{ $r->total_net }}</td>
 <td><span class="pill {{ $r->status==='paid'?'pill-ok':($r->status==='confirmed'?'pill-warn':'pill-mut') }}">{{ ['draft'=>'草稿','confirmed'=>'已确认','paid'=>'已发放'][$r->status] }}</span></td>
 </tr>
 @empty
 <tr><td colspan="5" class="muted center">暂无，点击上方生成</td></tr>
 @endforelse
 </table>
 </div>
</div>
@endsection