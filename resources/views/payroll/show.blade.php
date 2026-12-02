@extends('layouts.app')
@section('title','工资条 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card" style="margin-bottom:14px;">
        <div class="row">
            <div>
                <div style="font-size:17px;font-weight:700;">{{ $run->period }} 工资表</div>
                <div class="muted" style="font-size:13px;">共 {{ $run->employee_count }} 人 · 应发 {{ $run->total_gross }} · 实发 {{ $run->total_net }}</div>
            </div>
            @if($run->status==='draft')
            <form method="POST" action="{{ route('payroll.confirm',$run->id) }}">@csrf<button class="btn" style="width:auto;padding:8px 16px;">确认锁定</button></form>
            @endif
        </div>
    </div>

    <div class="card">
        <table class="list">
            <tr><th>员工</th><th>应发</th><th>五险个人</th><th>五险单位*</th><th>个税</th><th>实发</th><th>状态/发放</th></tr>
            @forelse($items as $it)
            <tr>
                <td>{{ optional($it->employee)->name }}</td>
                <td>{{ $it->gross }}</td>
                <td>{{ $it->social_personal }}</td>
                <td class="muted">{{ $it->social_company }}</td>
                <td>{{ $it->tax }}</td>
                <td style="font-weight:700;color:var(--green-700);">{{ $it->net }}</td>
                <td>
                    <span class="pill {{ $it->status==='paid'?'pill-ok':($it->status==='confirmed'?'pill-warn':'pill-mut') }}">{{ ['draft'=>'草稿','confirmed'=>'待发','paid'=>'已发放'][$it->status] }}</span>
                    @can('payroll.manage')
                    @if($it->status!=='paid')
                    <form method="POST" action="{{ route('payroll.pay',$it->id) }}" enctype="multipart/form-data" style="margin-top:6px;">
                        @csrf
                        <input type="file" name="receipt" accept="image/*,application/pdf" required style="font-size:12px;">
                        <button class="btn" style="width:auto;padding:4px 10px;font-size:12px;margin-top:4px;">上传回单并标记已发</button>
                    </form>
                    @else
                        @if($it->receipt_path)<a class="tag" href="{{ $it->receipt_path }}" target="_blank">查看回单</a>@endif
                    @endif
                    @endcan
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="muted center">无数据</td></tr>
            @endforelse
        </table>
        <div class="muted" style="font-size:12px;margin-top:10px;">* 五险单位部分仅管理后台可见，员工工资条不显示。</div>
    </div>
</div>
@endsection