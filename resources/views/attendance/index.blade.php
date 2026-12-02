@extends('layouts.app')
@section('title','我的考勤 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card">
        <div class="row" style="margin-bottom:10px;">
            <div class="label" style="margin:0;">考勤月份 {{ $month }}</div>
            <form method="GET" action="{{ route('attendance.index') }}">
                <input class="input" style="padding:6px 10px;width:130px;" type="month" name="month" value="{{ $month }}" onchange="this.form.submit()">
            </form>
        </div>
        @php
          $map=['normal'=>'正常','late'=>'迟到','early'=>'早退','late_early'=>'迟到+早退','missing_in'=>'缺上班卡','missing_out'=>'缺下班卡','absent'=>'旷工','rest'=>'休息','leave'=>'请假','outing'=>'外勤'];
          $late=0;$early=0;$absent=0;$full=0;
          foreach($rows as $r){ if($r->late_minutes>0)$late++; if($r->early_minutes>0)$early++; if(in_array($r->status,['absent','missing_in','missing_out']))$absent++; if($r->has_full_attendance)$full++; }
        @endphp
        <div class="grid" style="margin-bottom:12px;">
            <div class="stat"><div class="k">{{ $full }}</div><div class="l">满勤天数</div></div>
            <div class="stat"><div class="k">{{ $late }}</div><div class="l">迟到</div></div>
            <div class="stat"><div class="k">{{ $early }}</div><div class="l">早退</div></div>
            <div class="stat"><div class="k">{{ $absent }}</div><div class="l">缺卡/旷工</div></div>
        </div>
        <table class="list">
            <tr><th>日期</th><th>上班</th><th>下班</th><th>工时</th><th>状态</th></tr>
            @forelse($rows as $r)
            <tr>
                <td>{{ $r->work_date->format('m-d') }}</td>
                <td>{{ $r->first_in ? substr($r->first_in,0,5) : '—' }}</td>
                <td>{{ $r->last_out ? substr($r->last_out,0,5) : '—' }}</td>
                <td>{{ $r->is_workday ? ($r->work_minutes.'m') : '—' }}</td>
                <td><span class="pill {{ in_array($r->status,['normal','rest'])?'pill-ok':(in_array($r->status,['late','early','late_early','missing_in','missing_out'])?'pill-warn':'pill-bad') }}">{{ $map[$r->status] ?? $r->status }}</span></td>
            </tr>
            @empty
            <tr><td colspan="5" class="muted center">本月暂无考勤</td></tr>
            @endforelse
        </table>
    </div>
</div>
@endsection
