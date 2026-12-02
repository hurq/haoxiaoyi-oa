@extends('layouts.app')
@section('title','备用金 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    @if($accounts->isNotEmpty())
    <div class="grid" style="margin-bottom:14px;">
        @foreach($accounts as $a)
        <div class="stat" style="{{$a->isLow()? 'border:1px solid var(--danger);':''}}">
            <div class="k">{{$a->balance}}</div>
            <div class="l">{{$a->name}}@if($a->isLow()) <span class="pill pill-bad">不足</span>@endif</div>
            <div class="l">预警线 {{$a->threshold}}</div>
        </div>
        @endforeach
    </div>
    @endif

    <div class="card" style="margin-bottom:14px;">
        <div class="label">提交领取 / 花费</div>
        <form method="POST" action="{{ route('reserve.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="field"><label class="label">账户</label>
                <select class="input" name="account_id" required>
                    @foreach($accounts as $a)<option value="{{$a->id}}">{{$a->name}}（余 {{$a->balance}}）</option>@endforeach
                </select>
            </div>
            <div class="field"><label class="label">类型</label>
                <select class="input" name="type">
                    <option value="replenish">领取/补充</option>
                    <option value="spend">花费/报销</option>
                    <option value="refund">退回</option>
                </select>
            </div>
            <div class="field"><label class="label">金额</label><input class="input" type="number" step="0.01" name="amount" required></div>
            <div class="field"><label class="label">用途分类</label><input class="input" name="category" placeholder="如 办公用品/差旅/招待"></div>
            <div class="field"><label class="label">做什么花了多少</label><textarea class="input" name="description" rows="2" required></textarea></div>
            <div class="field"><label class="label">发生日期</label><input class="input" type="date" name="occurred_at" value="{{ date('Y-m-d') }}" required></div>
            <div class="field"><label class="label">凭证图片（选填）</label>
                <input type="hidden" name="voucher_url" id="voucher_url">
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <button type="button" class="btn btn-ghost" style="width:auto;padding:8px 14px;" onclick="mpVoucher()">🖼️ 从图片库选</button>
                    <label class="btn btn-ghost" style="width:auto;padding:8px 14px;cursor:pointer;position:relative;display:inline-block;">📤 上传<input type="file" name="voucher" accept="image/*" style="position:absolute;inset:0;opacity:0;cursor:pointer;" onchange="if(this.files[0])document.getElementById('vpreview').innerHTML='<span class=muted>'+this.files[0].name+'</span>'"></label>
                    <span id="vpreview"></span>
                </div>
            </div>
            @error('amount')<div class="alert alert-error">{{ $message }}</div>@enderror
            <button class="btn" type="submit">提交审批</button>
        </form>
    </div>

    <div class="card">
        <div class="label">我的备用金流水 <a class="tag" href="{{ route('reserve.notifications') }}">预警通知</a></div>
        <table class="list">
            <tr><th>账户</th><th>类型</th><th>金额</th><th>事由</th><th>凭证</th><th>状态</th></tr>
            @forelse($mine as $t)
            <tr>
                <td>{{ optional($t->account)->name }}</td>
                <td>{{ ['replenish'=>'领取','spend'=>'花费','refund'=>'退回'][$t->type] }}</td>
                <td>{{$t->amount}}</td>
                <td class="muted" style="font-size:13px;">{{ $t->description }}</td>
                <td>@if($t->voucher_path)<a href="{{$t->voucher_path}}" target="_blank"><img src="{{$t->voucher_path}}" style="height:34px;border-radius:4px;"></a>@else — @endif</td>
                <td><span class="pill {{ $t->status==='approved'?'pill-ok':($t->status==='pending'?'pill-warn':'pill-bad') }}">{{ ['pending'=>'待审批','approved'=>'已通过','rejected'=>'已驳回'][$t->status] }}</span></td>
            </tr>
            @empty
            <tr><td colspan="6" class="muted center">暂无</td></tr>
            @endforelse
        </table>
    </div>
</div>
@endsection
@section('scripts')
<script>
function mpVoucher(){
  openMediaPicker(function(u){
    document.getElementById('voucher_url').value=u;
    var img=document.createElement('img'); img.src=u; img.style.cssText='height:50px;border-radius:8px;';
    document.getElementById('vpreview').innerHTML=''; document.getElementById('vpreview').appendChild(img);
  });
}
</script>
@endsection