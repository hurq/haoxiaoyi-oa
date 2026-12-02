@extends('layouts.app')
@section('title','角色权限 · 好小蚁 OA')
@section('content')
@php
    $scopeMap = ['self'=>'仅本人','dept'=>'本部门及下属','company'=>'全公司','all'=>'平台'];
@endphp
<style>
  .perm-group { border:1px solid var(--line); border-radius:12px; margin-bottom:12px; overflow:hidden; }
  .perm-group .ghead { background:var(--green-50); padding:9px 14px; font-weight:700; color:var(--green-700); display:flex; justify-content:space-between; align-items:center; }
  .perm-row { display:flex; align-items:center; justify-content:space-between; padding:9px 14px; border-top:1px solid var(--line); gap:8px; flex-wrap:wrap; }
  .perm-row .pname { min-width:150px; }
  .perm-row .pname .slug { font-size:11px; color:var(--muted); display:block; }
  .perm-row .checks { display:flex; gap:10px; flex-wrap:wrap; }
  .perm-row label.ck { display:inline-flex; align-items:center; gap:4px; font-size:13px; background:#fff; border:1px solid var(--line); border-radius:999px; padding:3px 10px; cursor:pointer; }
  .perm-row label.ck:has(input:checked) { background:var(--green-50); border-color:var(--green-200); color:var(--green-700); font-weight:600; }
  .rolebar { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px; }
  .rolecard { border:1px solid var(--line); border-radius:12px; padding:10px 14px; min-width:210px; background:#fff; }
</style>
<div class="card">
    <div class="label">新建自定义角色</div>
    <form method="POST" action="{{ route('roles.store') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        @csrf
        <input class="input" style="width:150px;" name="name" placeholder="角色名(如 门店店长)" required>
        <input class="input" style="width:150px;" name="slug" placeholder="标识(小写字母/下划线)" required pattern="[a-z][a-z0-9_]{1,30}">
        <select class="input" style="width:150px;" name="scope">
            <option value="self">仅本人</option>
            <option value="dept">本部门及下属</option>
            <option value="company">全公司</option>
            <option value="all">平台</option>
        </select>
        <button class="btn" style="width:auto;padding:7px 16px;">创建</button>
    </form>
</div>

<div class="card">
    <div class="row" style="margin-bottom:10px;">
        <div class="label" style="margin:0;">角色数据范围（谁能看谁的数据；系统角色不可删）</div>
    </div>
    <div class="rolebar">
        @foreach($roles as $r)
        <div class="rolecard">
            <b>{{ $r->name }}</b>
            @if(!$r->is_system)<span class="pill pill-mut">自定义</span>@endif
            <div class="muted" style="font-size:12px;margin:2px 0 6px;">{{ $r->permissions->count() }} 项权限 · {{ $r->users->count() }} 人</div>
            <form method="POST" action="{{ route('roles.scope') }}">@csrf
                <input type="hidden" name="role_id" value="{{ $r->id }}">
                <select class="input" style="padding:5px 8px;font-size:13px;" name="scope" onchange="this.form.submit()">
                    @foreach($scopeMap as $k=>$t)<option value="{{ $k }}" @if($r->scope===$k) selected @endif>{{ $t }}</option>@endforeach
                </select>
            </form>
            @if(!$r->is_system)
            <form method="POST" action="{{ route('roles.delete',$r->id) }}" onsubmit="return confirm('删除该自定义角色？')" style="margin-top:6px;">@csrf
                <button class="btn btn-ghost" style="width:auto;padding:4px 10px;font-size:12px;color:var(--danger);">删除角色</button>
            </form>
            @endif
        </div>
        @endforeach
    </div>
</div>

<form method="POST" action="{{ route('roles.update') }}" id="permForm">
@csrf
@foreach($permissions as $group => $perms)
<div class="perm-group">
    <div class="ghead"><span>{{ $group }}</span><span class="muted" style="font-weight:400;font-size:12px;">{{ $perms->count() }} 项</span></div>
    @foreach($perms as $p)
    <div class="perm-row">
        <div class="pname">{{ $p->name }}<span class="slug">{{ $p->slug }}</span></div>
        <div class="checks">
            @foreach($roles as $r)
            <label class="ck">
                <input type="checkbox" name="perms[{{ $r->id }}][]" value="{{ $p->id }}" @if($r->permissions->contains('id',$p->id)) checked @endif>
                {{ $r->name }}
            </label>
            @endforeach
        </div>
    </div>
    @endforeach
</div>
@endforeach
<div class="card" style="position:sticky;bottom:10px;">
    <button class="btn" style="width:auto;padding:10px 34px;">保存权限设置</button>
    <span class="muted" style="font-size:12px;margin-left:12px;">保存后立即生效；员工角色的「打卡 / 本人工资条」为保底权限。</span>
</div>
</form>
@endsection