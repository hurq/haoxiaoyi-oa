@extends('layouts.app')
@section('title','资料库 · 好小蚁 OA')
@section('content')
<div class="card">
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <input class="input" style="max-width:220px;" name="q" placeholder="搜索标题/备注" value="{{ request('q') }}">
        <select class="input" style="width:auto;" name="category">
            <option value="">全部类型</option>
            <option value="note" @if(request('category')==='note') selected @endif>资料笔记</option>
            <option value="credential" @if(request('category')==='credential') selected @endif>账号密码</option>
            <option value="file" @if(request('category')==='file') selected @endif>文件</option>
        </select>
        @if($canManage)
        <label class="muted" style="font-size:13px;"><input type="checkbox" name="only_mine" value="1" @if(request('only_mine')) checked @endif> 只看我创建</label>
        @endif
        <button class="btn" style="width:auto;padding:8px 18px;">筛选</button>
        <a class="btn" style="width:auto;padding:8px 18px;text-decoration:none;" href="{{ route('documents.create') }}">+ 新建</a>
    </form>
    @if(!$canManage)
    <div class="muted" style="font-size:12px;margin-top:8px;">此处仅显示你创建的条目；管理员可在后台查看全部，避免关键信息公司不知情。</div>
    @endif
</div>

@foreach($docs as $d)
<div class="card">
    <div class="row">
        <div>
            <a href="{{ route('documents.show',$d->id) }}" style="font-size:16px;font-weight:700;">{{ $d->title }}</a>
            <span class="tag">{{ ['note'=>'资料','credential'=>'账号密码','file'=>'文件'][$d->category] }}</span>
            @if($d->secret)<span class="pill pill-warn">🔒 加密</span>@endif
            @if($d->file_path)<span class="tag">📎 {{ $d->file_name }}</span>@endif
        </div>
        <div class="muted" style="font-size:12px;">{{ optional($d->owner)->name ?: '系统' }} · {{ $d->updated_at->format('m-d H:i') }}</div>
    </div>
    @if($d->remark)<div class="muted" style="font-size:13px;margin-top:6px;">{{ $d->remark }}</div>@endif
</div>
@endforeach
@if($docs->isEmpty())
<div class="card muted center">还没有资料，点上方“+ 新建”。</div>
@endif
<div class="card">{{ $docs->links() }}</div>
@endsection