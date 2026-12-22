@extends('layouts.app')
@section('title','外勤记录 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
 <div class="card">
 <div class="row" style="margin-bottom:10px;">
 <div class="label" style="margin:0;">外勤记录 {{ $month }}</div>
 <form method="GET" action="{{ route('attendance.outdoor') }}">
 <input class="input" style="padding:6px 10px;width:130px;" type="month" name="month" value="{{ $month }}" onchange="this.form.submit()">
 </form>
 </div>
 <table class="list">
 <tr><th>日期</th><th>姓名</th><th>部门</th><th>打卡时间</th><th>类型</th><th>距离(m)</th><th>备注</th></tr>
 @forelse($rows as $r)
 <tr>
 <td>{{ $r->work_date->format('m-d') }}</td>
 <td>{{ $r->employee->name ?? '—' }}</td>
 <td class="muted">{{ optional($r->employee->department)->name ?? '—' }}</td>
 <td>{{ $r->at->format('H:i') }}</td>
 <td>{{ $r->type==='in' ? '上班' : '下班' }}</td>
 <td class="muted">{{ $r->distance_m !== null ? round($r->distance_m) : '—' }}</td>
 <td class="muted">{{ $r->remark ?? '' }}</td>
 </tr>
 @empty
 <tr><td colspan="7" class="muted center">本月暂无外勤记录</td></tr>
 @endforelse
 </table>
 </div>
</div>
@endsection
