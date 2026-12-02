@extends('layouts.app')
@section('title','预警通知 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card">
        <div class="label">总后台预警通知</div>
        @forelse($list as $n)
        <div style="border-bottom:1px solid var(--line);padding:12px 0;">
            <div class="row"><div style="font-weight:600;">{{ $n->title }}</div><div class="muted" style="font-size:12px;">{{ $n->created_at->diffForHumans() }}</div></div>
            <div class="muted" style="font-size:13px;">{{ $n->body }}</div>
        </div>
        @empty
        <div class="muted center">暂无通知</div>
        @endforelse
    </div>
</div>
@endsection