@extends('layouts.app')
@section('title','平台控制台')
@section('content')
@if($current)
<div class="alert alert-warn">当前处于「{{ \App\Models\Company::find($current)?->name }}」的公司视图中。<a href="{{ route('platform.exit') }}">返回平台</a></div>
@endif

<div class="row" style="margin-bottom:12px;">
 <div class="label" style="margin:0;">已开通公司（{{ $companies->count() }}）</div>
 <a class="btn btn-ghost" style="width:auto;padding:8px 14px;font-size:14px;" href="{{ route('platform.plans') }}"> 套餐与权限</a>
</div>

<div class="card" style="padding:0;overflow:hidden;">
 <table class="list">
 <tr><th>公司</th><th>编码</th><th>套餐</th><th>员工</th><th>老板账户</th><th>状态</th><th style="text-align:right">操作</th></tr>
 @forelse($companies as $c)
 <tr>
 <td><b>{{ $c->name }}</b></td>
 <td class="muted">{{ $c->code }}</td>
 <td><span class="tag">{{ $c->plan }}</span></td>
 <td>{{ $counts[$c->id] ?? 0 }}</td>
 <td class="muted">{{ optional($owners[$c->id] ?? null)->phone }}</td>
 <td><span class="pill {{ $c->status==='active'?'pill-ok':'pill-bad' }}">{{ $c->status==='active'?'正常':'停用' }}</span></td>
 <td style="text-align:right;white-space:nowrap;">
 <form method="POST" action="{{ route('platform.switch',$c->id) }}" style="display:inline;">@csrf<button class="btn" style="width:auto;padding:5px 12px;font-size:13px;">进入</button></form>
 <form method="POST" action="{{ route('platform.toggle',$c->id) }}" style="display:inline;margin-left:4px;">@csrf<button class="btn btn-ghost" style="width:auto;padding:5px 12px;font-size:13px;">{{ $c->status==='active'?'停用':'启用' }}</button></form>
 </td>
 </tr>
 @empty
 <tr><td colspan="7" class="muted center">暂无公司</td></tr>
 @endforelse
 </table>
</div>

<div class="card">
 <div class="label">新增开户（自动初始化：配置 / 部门 / 角色权限 / 假种 / 备用金 / 老板账户）</div>
 <form method="POST" action="{{ route('platform.store') }}">
 @csrf
 <div class="grid">
 <div class="field"><label class="label">公司名称 *</label><input class="input" name="name" required></div>
 <div class="field"><label class="label">企业编码（信用代码）*</label><input class="input" name="code" required></div>
 <div class="field"><label class="label">联系电话</label><input class="input" name="contact_phone"></div>
 <div class="field"><label class="label">地址</label><input class="input" name="address"></div>
 <div class="field"><label class="label">套餐</label>
 <select class="input" name="plan">
 @foreach(($plans ?? collect()) as $p)
 <option value="{{ $p->slug }}" @if($p->slug==='pro') selected @endif>{{ $p->name }} @if($p->price_label)（{{ $p->price_label }}）@endif</option>
 @endforeach
 @if(!($plans ?? collect())->count())
 <option value="free">免费版</option><option value="trial">试用版</option><option value="standard">标准版</option><option value="pro" selected>专业版</option><option value="enterprise">企业版</option>
 @endif
 </select>
 </div>
 <div class="field"><label class="label">老板手机号 *</label><input class="input" name="owner_phone" inputmode="numeric" maxlength="11" required></div>
 <div class="field"><label class="label">老板姓名 *</label><input class="input" name="owner_name" required></div>
 <div class="field"><label class="label">初始密码（留空=手机后6位）</label><input class="input" name="owner_password"></div>
 </div>
 @error('code')<div class="alert alert-error">{{ $message }}</div>@enderror
 <button class="btn" type="submit">立即开户</button>
 </form>
</div>
@endsection
