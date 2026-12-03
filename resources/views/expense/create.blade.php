@extends('layouts.app')
@section('title','提交报销 · 好小蚁 OA')
@section('content')
<form method="POST" action="{{ route('expense.store') }}">
@csrf
<div class="card">
    <div class="label">报销信息</div>
    <div class="grid">
        <div class="field"><label class="label">报销事由 *</label><input class="input" name="title" required maxlength="120" placeholder="例如：上海客户拜访差旅"></div>
        <div class="field"><label class="label">费用类型 *</label>
            <select class="input" name="category">
                @foreach($categories as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="field"><label class="label">备注说明（可选）</label><textarea class="input" name="reason" rows="2" maxlength="1000" placeholder="出差背景、项目归属、审批参考等"></textarea></div>
</div>

<div class="card">
    <div class="row" style="margin-bottom:10px;">
        <div class="label" style="margin:0;">费用明细（合计 <b id="totalTxt">¥0.00</b>）</div>
        <button type="button" class="btn btn-ghost" style="width:auto;padding:7px 14px;font-size:13px;" onclick="addItem()">添加一行</button>
    </div>
    <div id="items"></div>
</div>

<div class="card" style="display:flex;gap:10px;">
    <button class="btn" type="submit" style="width:auto;padding:10px 26px;">提交报销</button>
    <a class="btn btn-ghost" style="width:auto;padding:10px 20px;" href="{{ route('expense.index') }}">返回列表</a>
</div>
</form>

<template id="rowTpl">
<div class="item-row" style="display:grid;grid-template-columns:130px 110px 120px 1fr auto;gap:8px;align-items:center;padding:8px 0;border-bottom:1px solid var(--line);">
    <input class="input it-date" type="date" value="{{ date('Y-m-d') }}">
    <select class="input it-cat">
        @foreach($categories as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
    </select>
    <input class="input it-amount" type="number" step="0.01" min="0.01" placeholder="金额">
    <input class="input it-remark" maxlength="200" placeholder="说明，如 高铁票 上海-杭州">
    <div style="display:flex;gap:6px;align-items:center;">
        <button type="button" class="btn btn-ghost" style="width:auto;padding:6px 10px;font-size:12.5px;" onclick="addReceipt(this)">凭证</button>
        <span class="rc-list muted" style="font-size:12px;"></span>
        <button type="button" class="btn btn-ghost" style="width:auto;padding:6px 10px;font-size:12.5px;" onclick="delItem(this)">删</button>
    </div>
    <input type="hidden" class="it-receipts" name="items[IDX][receipts]" value="">
    <input type="hidden" class="it-date-n" name="items[IDX][date]" value="{{ date('Y-m-d') }}">
    <input type="hidden" class="it-cat-n" name="items[IDX][category]" value="other">
    <input type="hidden" class="it-amount-n" name="items[IDX][amount]" value="">
    <input type="hidden" class="it-remark-n" name="items[IDX][remark]" value="">
</div>
</template>

<script>
var idx = 0;
function addItem(){
  var tpl = document.getElementById('rowTpl').innerHTML;
  var html = tpl.replace(/IDX/g, idx);
  var div = document.createElement('div'); div.innerHTML = html;
  var row = div.firstElementChild;
  document.getElementById('items').appendChild(row);
  sync();
  idx++;
}
function delItem(btn){ btn.closest('.item-row').remove(); reindex(); total(); }
function addReceipt(btn){
  openMediaPicker(function(u){
    var row = btn.closest('.item-row');
    var inp = row.querySelector('.it-receipts');
    var list = inp.value ? inp.value.split(',') : [];
    list.push(u); inp.value = list.join(',');
    row.querySelector('.rc-list').textContent = list.length + ' 张凭证';
  });
}
function reindex(){
  document.querySelectorAll('.item-row').forEach(function(r,i){
    ['date','category','amount','remark','receipts'].forEach(function(f){
      var el = r.querySelector('.it-'+f); if(el) el.name = 'items['+i+']['+f+']';
    });
  });
}
function sync(){
  document.querySelectorAll('.item-row').forEach(function(r){
    r.querySelector('.it-date-n') && (r.querySelector('.it-date-n').value = r.querySelector('.it-date').value);
  });
}
function total(){
  var t = 0;
  document.querySelectorAll('.item-row').forEach(function(r){
    r.querySelector('.it-date-n').value = r.querySelector('.it-date').value;
    r.querySelector('.it-cat-n').value = r.querySelector('.it-cat').value;
    r.querySelector('.it-amount-n').value = r.querySelector('.it-amount').value;
    r.querySelector('.it-remark-n').value = r.querySelector('.it-remark').value;
    t += parseFloat(r.querySelector('.it-amount').value) || 0;
  });
  document.getElementById('totalTxt').textContent = '¥' + t.toFixed(2);
}
document.addEventListener('input', total);
document.addEventListener('change', total);
document.querySelector('form').addEventListener('submit', total);
addItem();
</script>
@endsection
