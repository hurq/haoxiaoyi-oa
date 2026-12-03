@extends('layouts.app')
@section('title','费用报销 · 好小蚁 OA')
@section('content')
@php
  $u = request()->user();
  $tabs = [['mine','我的报销']];
  if ($u->hasPermission('expense.approve') || $u->is_super_admin) $tabs[] = ['pending','待我审批'];
  if ($u->hasPermission('expense.pay') || $u->is_super_admin) $tabs[] = ['payable','待付款'];
  if ($u->hasPermission('expense.approve') || $u->hasPermission('expense.pay') || $u->is_super_admin) $tabs[] = ['all','全部报销'];
  $sp = fn($s) => ['pending'=>'pill-warn','approved'=>'pill-warn','paid'=>'pill-ok','rejected'=>'pill-bad','canceled'=>'pill-mut'][$s] ?? 'pill-mut';
@endphp

<div class="card" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
    @foreach($tabs as $t)
    <a class="btn {{ $tab===$t[0] ? '' : 'btn-ghost' }}" style="width:auto;padding:8px 16px;font-size:14px;" href="{{ route('expense.index',['tab'=>$t[0]]) }}">{{ $t[1] }}</a>
    @endforeach
    <span style="flex:1;"></span>
    @can('expense.apply')
    <a class="btn" style="width:auto;padding:8px 16px;font-size:14px;" href="{{ route('expense.create') }}">新建报销</a>
    @endcan
</div>

<div class="card">
    <div class="label">本月概览（公司）</div>
    <div class="grid3">
        <div class="stat"><div class="k">{{ $stats['count'] }}</div><div class="l">本月报销单</div></div>
        <div class="stat"><div class="k">{{ $stats['pending'] + $stats['approved'] }}</div><div class="l">流程中</div></div>
        <div class="stat"><div class="k">¥{{ number_format($stats['paid_amount'], 2) }}</div><div class="l">已支付金额</div></div>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <table class="list">
        <tr><th>单号</th><th>事由</th><th>类型</th><th>@if($tab!=='mine')申请人@endif</th><th>金额</th><th>状态</th><th>提交时间</th></tr>
        @forelse($claims as $c)
        <tr onclick="location='{{ route('expense.show',$c->id) }}'" style="cursor:pointer;">
            <td class="muted">{{ $c->bill_no }}</td>
            <td><b>{{ $c->title }}</b></td>
            <td><span class="tag">{{ $c->categoryName() }}</span></td>
            <td>@if($tab!=='mine'){{ optional($c->employee)->name }}@endif</td>
            <td><b>¥{{ number_format((float)$c->total_amount, 2) }}</b></td>
            <td><span class="pill {{ $sp($c->status) }}">{{ $c->statusName() }}</span></td>
            <td class="muted">{{ $c->created_at->format('m-d H:i') }}</td>
        </tr>
        @empty
        <tr><td colspan="7" class="muted center">暂无报销单</td></tr>
        @endforelse
    </table>
</div>
@endsection
