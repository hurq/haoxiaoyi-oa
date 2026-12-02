@extends('layouts.app')
@section('title','套餐与权限')
@section('content')
@php
 $groups = [];
 foreach ($catalog as $p) { $groups[$p[2]][] = $p; } // group => [[slug,name,group]]
@endphp

<div class="row" style="margin-bottom:12px;">
 <div class="label" style="margin:0;">套餐权限定义 · 每个套餐可开通哪些功能</div>
 <a class="btn btn-ghost" style="width:auto;padding:8px 14px;font-size:14px;" href="{{ route('platform.index') }}">← 返回平台</a>
</div>

<div class="alert alert-success">勾选即代表该套餐包含对应功能能力；开通企业时可在此选择套餐，也方便向客户说明「试用/标准/专业/企业」各包含什么。</div>

<div style="display:grid;grid-template-columns:1fr;gap:14px;">
 @foreach($plans as $plan)
 <form class="card" method="POST" action="{{ route('platform.plans.update',$plan->id) }}">
 @csrf
 <div class="row" style="align-items:flex-start;gap:12px;">
 <div style="flex:1;min-width:220px;">
 <div class="grid" style="grid-template-columns:1fr 1fr;">
 <div class="field" style="margin-bottom:8px;"><label class="label">套餐名称</label><input class="input" name="name" value="{{ $plan->name }}"></div>
 <div class="field" style="margin-bottom:8px;"><label class="label">价格标签</label><input class="input" name="price_label" value="{{ $plan->price_label }}" placeholder="¥0 · 永久 / 按需 / 定制"></div>
 </div>
 <div class="field" style="margin-bottom:8px;"><label class="label">一句话说明</label><input class="input" name="tagline" value="{{ $plan->tagline }}"></div>
 <label class="label" style="display:flex;gap:6px;align-items:center;"><input type="checkbox" name="active" value="1" @if($plan->active) checked @endif> 启用该套餐</label>
 </div>
 <div style="text-align:right;">
 <span class="pill pill-ok">{{ count($plan->permissions ?? []) }} 项权限</span>
 <div style="margin-top:8px;">
 <button class="btn" style="width:auto;padding:8px 16px;font-size:14px;">保存</button>
 @if(!in_array($plan->slug,['free','trial','standard','pro'],true))
 <button class="btn btn-danger" style="width:auto;padding:8px 14px;font-size:14px;" formaction="{{ route('platform.plans.delete',$plan->id) }}" onclick="return confirm('删除该套餐？')">删除</button>
 @endif
 </div>
 </div>
 </div>
 <div style="border-top:1px solid var(--line);margin-top:12px;padding-top:12px;">
 @foreach($groups as $gname=>$items)
 <div style="margin-bottom:8px;">
 <div class="label" style="margin-bottom:5px;font-weight:700;">{{ $gname }}</div>
 <div style="display:flex;flex-wrap:wrap;gap:6px;">
 @foreach($items as $it)
 @php $on = in_array($it[0], $plan->permissions ?? [], true); $isPlatform = $it[0]==='platform.manage'; @endphp
 <label style="border:1px solid {{ $on?'var(--green-200)':'var(--line)' }};background:{{ $on?'var(--green-50)':'#fff' }};color:{{ $on?'var(--green-700)':'var(--muted)' }};border-radius:999px;padding:3px 12px;font-size:12.5px;cursor:pointer;display:inline-flex;gap:5px;align-items:center;">
 <input type="checkbox" name="permissions[]" value="{{ $it[0] }}" @if($on) checked @endif @if($isPlatform) disabled @endif> {{ $it[1] }}
 </label>
 @endforeach
 </div>
 </div>
 @endforeach
 </div>
 </form>
 @endforeach
</div>

<div class="card">
 <div class="label">新增套餐</div>
 <form method="POST" action="{{ route('platform.plans.store') }}">
 @csrf
 <div class="grid" style="grid-template-columns:1fr 1fr;">
 <div class="field"><label class="label">套餐名称 *</label><input class="input" name="name" required placeholder="如 旗舰版"></div>
 <div class="field"><label class="label">标识 slug（可选）</label><input class="input" name="slug" placeholder="自动"></div>
 <div class="field"><label class="label">价格标签</label><input class="input" name="price_label"></div>
 <div class="field"><label class="label">说明</label><input class="input" name="tagline"></div>
 </div>
 <button class="btn" style="width:auto;padding:9px 18px;" type="submit">创建（创建后在上方勾选权限）</button>
 </form>
</div>
@endsection
