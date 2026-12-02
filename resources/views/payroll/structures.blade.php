@extends('layouts.app')
@section('title','薪资结构 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card">
        <div class="label">员工薪资结构（后台可调；基本工资+满勤+岗位补贴 另行加业绩提成）</div>
        <form method="POST" action="{{ route('payroll.structures.save') }}">
            @csrf
            <table class="list">
                <tr><th>员工</th><th>基本工资</th><th>岗位补贴</th><th>满勤奖</th><th>社保基数</th><th>专项附加(月)</th></tr>
                @foreach($employees as $e)
                @php $s = $structures[$e->id] ?? null; @endphp
                <tr>
                    <td>{{ $e->name }}<div class="muted" style="font-size:11px;">{{ optional($e->department)->name }}</div></td>
                    <td><input class="input" style="padding:6px;width:90px;" name="rows[{{ $e->id }}][base_wage]" value="{{ $s->base_wage ?? 0 }}"></td>
                    <td><input class="input" style="padding:6px;width:80px;" name="rows[{{ $e->id }}][post_allowance]" value="{{ $s->post_allowance ?? 0 }}"></td>
                    <td><input class="input" style="padding:6px;width:70px;" name="rows[{{ $e->id }}][attendance_bonus]" value="{{ $s->attendance_bonus ?? 100 }}"></td>
                    <td><input class="input" style="padding:6px;width:90px;" name="rows[{{ $e->id }}][social_base]" value="{{ $s->social_base ?? '' }}" placeholder="默认=基本工资"></td>
                    <td><input class="input" style="padding:6px;width:80px;" name="rows[{{ $e->id }}][special_deduction_monthly]" value="{{ $s->special_deduction_monthly ?? 0 }}"></td>
                </tr>
                @endforeach
            </table>
            <button class="btn" style="margin-top:12px;">保存</button>
        </form>
    </div>
</div>
@endsection