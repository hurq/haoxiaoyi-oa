@extends('layouts.app')
@section('title','补卡审批 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card">
        <div class="label">待审批补卡</div>
        @forelse($patches as $p)
        <div style="border:1px solid var(--line);border-radius:12px;padding:14px;margin-bottom:12px;">
            <div class="row"><div><b>{{ optional($p->employee)->name }}</b> · {{ $p->type==='in'?'上班':'下班' }}卡</div><div class="muted">{{ $p->work_date->format('Y-m-d') }} {{ $p->time }}</div></div>
            <div class="muted" style="margin:8px 0;">事由：{{ $p->reason }}</div>
            <div class="row">
                <form method="POST" action="{{ route('patch.approve',$p->id) }}" style="flex:1;margin-right:6px;">@csrf<button class="btn">通过</button></form>
                <form method="POST" action="{{ route('patch.reject',$p->id) }}" style="flex:1;margin-left:6px;">@csrf<input class="input" name="remark" placeholder="驳回原因" style="margin-bottom:6px;"><button class="btn btn-ghost">驳回</button></form>
            </div>
        </div>
        @empty
        <div class="muted center">没有待办</div>
        @endforelse
    </div>
</div>
@endsection
