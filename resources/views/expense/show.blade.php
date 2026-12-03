@extends('layouts.app')
@section('title','报销详情 · 好小蚁 OA')
@section('content')
@php
  $u = request()->user();
  $canApprove = ($u->hasPermission('expense.approve') || $u->is_super_admin) && $claim->status==='pending';
  $canPay = ($u->hasPermission('expense.pay') || $u->is_super_admin) && $claim->status==='approved';
  $canCancel = $isOwner && $claim->status==='pending';
  $sp = ['pending'=>'pill-warn','approved'=>'pill-warn','paid'=>'pill-ok','rejected'=>'pill-bad','canceled'=>'pill-mut'][$claim->status];
  $pm = ['wechat'=>'微信','alipay'=>'支付宝','bank'=>'银行转账','cash'=>'现金'];
@endphp

<div class="card">
    <div class="row">
        <div>
            <div style="font-size:18px;font-weight:800;">{{ $claim->title }}</div>
            <div class="muted" style="font-size:13px;">{{ $claim->bill_no }} · {{ optional($claim->employee)->name }} · {{ $claim->created_at->format('Y-m-d H:i') }}</div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:22px;font-weight:850;color:var(--green-700);">¥{{ number_format((float)$claim->total_amount, 2) }}</div>
            <span class="pill {{ $sp }}">{{ $claim->statusName() }}</span>
        </div>
    </div>
    <div style="margin-top:10px;" class="muted">费用类型：{{ $claim->categoryName() }}@if($claim->reason) 　说明：{{ $claim->reason }}@endif</div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <table class="list">
        <tr><th>日期</th><th>类型</th><th>金额</th><th>说明</th><th>凭证</th></tr>
        @forelse($claim->items as $it)
        <tr>
            <td>{{ $it->expense_date->format('m-d') }}</td>
            <td><span class="tag">{{ $it->categoryName() }}</span></td>
            <td><b>¥{{ number_format((float)$it->amount, 2) }}</b></td>
            <td class="muted">{{ $it->remark }}</td>
            <td>
                @if($it->receipts)
                    @foreach($it->receipts as $r)<a href="{{ $r }}" target="_blank"><img src="{{ $r }}" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid var(--line);margin-right:4px;"></a>@endforeach
                @else <span class="muted">—</span> @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="5" class="muted center">无明细</td></tr>
        @endforelse
    </table>
</div>

<div class="card">
    <div class="label">流转记录</div>
    <div style="font-size:14px;line-height:2;">
        <div>提交 · {{ optional($claim->employee)->name }} · {{ $claim->created_at->format('Y-m-d H:i') }}</div>
        @if($claim->approved_at)
        <div>{{ $claim->status==='rejected' ? '驳回' : '审批通过' }} · {{ optional(\App\Models\Employee::find($claim->approver_employee_id))->name }} · {{ $claim->approved_at->format('Y-m-d H:i') }}@if($claim->approve_remark)（{{ $claim->approve_remark }}）@endif</div>
        @endif
        @if($claim->paid_at)
        <div>已支付 · {{ optional(\App\Models\Employee::find($claim->payer_employee_id))->name }} · {{ $claim->paid_at->format('Y-m-d H:i') }} · {{ $pm[$claim->payment_method] ?? $claim->payment_method }}
            @if($claim->payment_voucher)<a href="{{ $claim->payment_voucher }}" target="_blank">支付回单</a>@endif</div>
        @endif
        @if($claim->status==='canceled')<div>已撤销</div>@endif
    </div>
</div>

@if($canApprove)
<div class="card">
    <div class="label">审批</div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <form method="POST" action="{{ route('expense.approve',$claim->id) }}" style="flex:1;min-width:220px;display:flex;gap:8px;">
            @csrf
            <input class="input" name="remark" placeholder="审批意见（可选）" maxlength="200">
            <button class="btn" style="width:auto;padding:9px 18px;">通过</button>
        </form>
        <form method="POST" action="{{ route('expense.reject',$claim->id) }}" style="flex:1;min-width:220px;display:flex;gap:8px;">
            @csrf
            <input class="input" name="remark" placeholder="驳回原因" maxlength="200" required>
            <button class="btn btn-danger" style="width:auto;padding:9px 18px;">驳回</button>
        </form>
    </div>
</div>
@endif

@if($canPay)
<div class="card">
    <div class="label">财务付款</div>
    <form method="POST" action="{{ route('expense.pay',$claim->id) }}" enctype="multipart/form-data">
        @csrf
        <div class="grid">
            <div class="field"><label class="label">支付方式</label>
                <select class="input" name="payment_method">
                    <option value="wechat">微信</option><option value="alipay">支付宝</option>
                    <option value="bank" selected>银行转账</option><option value="cash">现金</option>
                </select>
            </div>
            <div class="field"><label class="label">支付回单（可选）</label>
                <input type="hidden" name="voucher" id="pv">
                <div style="display:flex;gap:8px;align-items:center;">
                    <button type="button" class="btn btn-ghost" style="width:auto;padding:8px 14px;" onclick="openMediaPicker(function(u){document.getElementById('pv').value=u;document.getElementById('pvs').textContent='已选择凭证 ✓';})">从图片库选择</button>
                    <span id="pvs" class="muted" style="font-size:12px;"></span>
                </div>
            </div>
        </div>
        <button class="btn" style="width:auto;padding:9px 20px;" type="submit">标记已支付</button>
    </form>
</div>
@endif

@if($canCancel)
<form method="POST" action="{{ route('expense.cancel',$claim->id) }}" onsubmit="return confirm('确定撤销该报销单？')">
    @csrf
    <button class="btn btn-ghost" style="width:auto;padding:8px 18px;" type="submit">撤销申请</button>
</form>
@endif
@endsection
