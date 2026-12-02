@extends('layouts.app')
@section('title','团队考勤 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card">
        <div class="row" style="margin-bottom:10px;">
            <div class="label" style="margin:0;">团队考勤 {{ $month }}</div>
            <form method="GET" action="{{ route('attendance.team') }}">
                <input class="input" style="padding:6px 10px;width:130px;" type="month" name="month" value="{{ $month }}" onchange="this.form.submit()">
            </form>
        </div>
        <table class="list">
            <tr><th>员工</th><th>部门</th><th>出勤天</th><th>满勤</th><th>迟到</th><th>缺卡/旷</th></tr>
            @forelse($employees as $e)
            @php $list=$dailies->get($e->id, collect()); $att=0;$full=0;$late=0;$abs=0;
              foreach($list as $d){ if($d->is_workday && $d->first_in)$att++; if($d->has_full_attendance)$full++; if($d->late_minutes>0)$late++; if(in_array($d->status,['absent','missing_in','missing_out']))$abs++; } @endphp
            <tr>
                <td>{{ $e->name }}</td>
                <td class="muted">{{ optional($e->department)->name ?? '—' }}</td>
                <td>{{ $att }}</td>
                <td>{{ $full }}</td>
                <td>{{ $late>0? ('<span class=pill-warn>'.$late.'</span>'):$late }}</td>
                <td>{{ $abs }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="muted center">无可见员工</td></tr>
            @endforelse
        </table>
    </div>
</div>
@endsection
