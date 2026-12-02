@extends('layouts.app')
@section('title','备用金审批 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card">
        <div class="label">待审批备用金 <a class="tag" href="{{ route('reserve.accounts') }}">账户/预警线</a></div>
        @forelse($rows as $t)
        <div style="border:1px solid var(--line);border-radius:12px;padding:14px;margin:12px 0;">
            <div class="row"><div><b>{{ optional($t->employee)->name }}</b> · {{ ['replenish'=>'领取','spend'=>'花费','refund'=>'退回'][$t->type] }} · <b>{{ $t->amount }}</b> 元</div><div class="muted">{{ optional($t->account)->name }}</div></div>
            <div class="muted" style="margin:8px 0;">{{ $t->category }}｜{{ $t->description }}（{{ $t->occurred_at->format('Y-m-d') }}）</div>
            <div class="row">
                <form method="POST" action="{{ route('reserve.approve',$t->id) }}" style="flex:1;margin-right:6px;">@csrf<button class="btn">通过</button></form>
                <form method="POST" action="{{ route('reserve.reject',$t->id) }}" style="flex:1;margin-left:6px;">@csrf<input class="input" name="remark" placeholder="驳回原因" style="margin-bottom:6px;"><button class="btn btn-ghost">驳回</button></form>
            </div>
            @error('amount')<div class="alert alert-error">{{ $message }}</div>@enderror
        </div>
        @empty
        <div class="muted center">没有待办</div>
        @endforelse
    </div>
</div>
@endsection