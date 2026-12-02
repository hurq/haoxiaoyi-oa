@extends('layouts.app')
@section('title','消息 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card">
        <div class="label">我的消息（{{ $list->count() }}）</div>
        @forelse($list as $n)
        <div style="border-bottom:1px solid var(--line);padding:12px 0;">
            <div class="row">
                <div style="font-weight:600;">
                    @unless($n->is_read)<span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--danger);margin-right:6px;"></span>@endunless
                    {{ $n->title }}
                </div>
                <div class="muted" style="font-size:12px;">{{ $n->created_at->diffForHumans() }}</div>
            </div>
            <div class="muted" style="font-size:13px;margin-top:4px;">{{ $n->body }}</div>
            @if($n->link)<a href="{{ $n->link }}" style="font-size:13px;">查看 →</a>@endif
        </div>
        @empty
        <div class="muted center" style="padding:20px 0;">暂无消息</div>
        @endforelse
    </div>
</div>
@endsection