@extends('layouts.app')
@section('title','备用金账户 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card" style="margin-bottom:14px;">
        <div class="label">新建/编辑账户</div>
        <form method="POST" action="{{ route('reserve.accounts.save') }}">
            @csrf
            <div class="field"><label class="label">名称</label><input class="input" name="name" placeholder="如 行政备用金" required></div>
            <div class="field"><label class="label">期初余额</label><input class="input" type="number" step="0.01" name="opening_balance" value="0" required></div>
            <div class="field"><label class="label">预警线（低于则通知总后台）</label><input class="input" type="number" step="0.01" name="threshold" value="1000" required></div>
            <button class="btn">保存</button>
        </form>
    </div>
    <div class="card">
        <div class="label">账户列表</div>
        <table class="list">
            <tr><th>名称</th><th>结余</th><th>期初</th><th>预警线</th><th></th></tr>
            @foreach($list as $a)
            <tr>
                <td>{{$a->name}}</td>
                <td style="{{$a->isLow()?'color:var(--danger);font-weight:700;':''}}">{{$a->balance}}</td>
                <td class="muted">{{$a->opening_balance}}</td>
                <td class="muted">{{$a->threshold}}</td>
                <td>
                    <form method="POST" action="{{ route('reserve.accounts.save') }}">@csrf
                        <input type="hidden" name="id" value="{{$a->id}}">
                        <input type="hidden" name="name" value="{{$a->name}}">
                        <input type="hidden" name="opening_balance" value="{{$a->opening_balance}}">
                        <input class="input" style="width:90px;padding:4px;" type="number" step="0.01" name="threshold" value="{{$a->threshold}}">
                        <button class="btn btn-ghost" style="width:auto;padding:4px 10px;font-size:12px;">存预警线</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </table>
    </div>
</div>
@endsection