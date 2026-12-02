@extends('layouts.app')
@section('title','请假审批 · 好小蚁 OA')
@section('content')
<div class="card">
    <div class="label">待审批请假（批准前可确认/调整假期类型）</div>
    @forelse($rows as $l)
    <div style="border:1px solid var(--line);border-radius:12px;padding:14px;margin:12px 0;">
        <div class="row"><div><b>{{ optional($l->employee)->name }}</b> · {{ optional($l->type)->name ?: '未分类' }} · {{ $l->days }} 天</div><div class="muted">{{ $l->start_date->format('Y-m-d') }} ~ {{ $l->end_date->format('Y-m-d') }}</div></div>
        <div class="muted" style="margin:8px 0;">事由：{{ $l->reason }}@if($l->attachment)｜附件：{{ $l->attachment }}@endif</div>
        <div class="row">
            <form method="POST" action="{{ route('leave.approve',$l->id) }}" style="flex:1;margin-right:6px;">@csrf
                <select class="input" name="leave_type_id" style="margin-bottom:6px;">
                    <option value="">保持原类型</option>
                    @foreach($allTypes as $t)<option value="{{ $t->id }}" @if($l->leave_type_id==$t->id) selected @endif>{{ $t->name }}</option>@endforeach
                </select>
                <button class="btn">批准</button>
            </form>
            <form method="POST" action="{{ route('leave.reject',$l->id) }}" style="flex:1;margin-left:6px;">@csrf<input class="input" name="remark" placeholder="驳回原因" style="margin-bottom:6px;"><button class="btn btn-ghost">驳回</button></form>
        </div>
        @error('days')<div class="alert alert-error">{{ $message }}</div>@enderror
    </div>
    @empty
    <div class="muted center">没有待办</div>
    @endforelse
</div>
@endsection
