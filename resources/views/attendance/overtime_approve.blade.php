@extends('layouts.app')
@section('title','加班审批 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card">
        <div class="label">待审批加班</div>
        <a class="tag" href="{{ route('patch.pending') }}">补卡审批</a>
        @forelse($rows as $o)
        <div style="border:1px solid var(--line);border-radius:12px;padding:14px;margin:12px 0;">
            <div class="row"><div><b>{{ optional($o->employee)->name }}</b> · {{ $o->hours }}小时 · {{ $o->settlement==='pay'?'加班费':'调休' }}</div><div class="muted">{{ $o->work_date->format('Y-m-d') }}</div></div>
            <div class="muted" style="margin:8px 0;">{{ \Illuminate\Support\Carbon::parse($o->start_at)->format('H:i') }}–{{ \Illuminate\Support\Carbon::parse($o->end_at)->format('H:i') }} {{ $o->reason }}</div>
            <div class="row">
                <form method="POST" action="{{ route('overtime.approve',$o->id) }}" style="flex:1;margin-right:6px;">@csrf<button class="btn">通过</button></form>
                <form method="POST" action="{{ route('overtime.reject',$o->id) }}" style="flex:1;margin-left:6px;">@csrf<input class="input" name="remark" placeholder="驳回原因" style="margin-bottom:6px;"><button class="btn btn-ghost">驳回</button></form>
            </div>
        </div>
        @empty
        <div class="muted center">没有待办</div>
        @endforelse
    </div>
</div>
@endsection
