@extends('layouts.app')
@section('title','员工 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card">
        <div class="row" style="margin-bottom:10px;">
            <div class="label" style="margin:0;">员工名册（{{ $employees->count() }}）</div>
            @can('employee.manage')<a class="btn" style="width:auto;padding:8px 14px;font-size:14px;" href="{{ route('employees.create') }}">+ 入职登记</a>@endcan
        </div>
        <table class="list">
            <tr><th>姓名</th><th>部门</th><th>状态</th><th>合同</th></tr>
            @forelse($employees as $e)
            @php $cc = $e->contractCompliance(); @endphp
            <tr>
                <td><a href="{{ route('employees.show',$e->id) }}">{{ $e->name }}</a><div class="muted" style="font-size:11px;">{{ $e->employee_no }}</div></td>
                <td class="muted">{{ optional($e->department)->name ?? '—' }}</td>
                <td><span class="pill {{ $e->status==='onboarded'?'pill-ok':($e->status==='resigned'||$e->status==='closed'?'pill-mut':'pill-warn') }}">{{ ['pending'=>'待入职','onboarded'=>'在职','resigned'=>'离职','closed'=>'已关账'][$e->status] }}</span></td>
                <td>
                    @if($cc==='need_sign')<span class="pill pill-bad">超1月未签!</span>
                    @elseif($cc==='warn_expiring')<span class="pill pill-warn">将到期</span>
                    @elseif($e->contract_status==='signed')<span class="pill pill-ok">已签</span>
                    @else<span class="pill pill-mut">未签</span>@endif
                </td>
            </tr>
            @empty
            <tr><td colspan="4" class="muted center">暂无</td></tr>
            @endforelse
        </table>
    </div>
</div>
@endsection