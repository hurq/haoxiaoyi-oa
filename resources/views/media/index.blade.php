@extends('layouts.app')
@section('title','图片库 · 好小蚁 OA')
@section('content')
<div class="card">
    <form method="POST" action="{{ route('media.upload') }}" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        @csrf
        <input type="hidden" name="usage" value="{{ request('usage','other') }}">
        <label class="btn btn-ghost" style="width:auto;padding:8px 18px;cursor:pointer;position:relative;display:inline-block;">
            📤 上传图片/文件<input type="file" name="file" accept="image/*,.pdf" style="position:absolute;inset:0;opacity:0;cursor:pointer;" onchange="this.form.submit()">
        </label>
        <span class="muted" style="font-size:13px;">支持 JPG/PNG/GIF/WebP/PDF，≤10MB，上传后自动进图片库可复用。</span>
    </form>
</div>

<div class="card">
    <div class="row" style="margin-bottom:10px;">
        <div class="label" style="margin:0;">图片库（{{ $items->total() }} 项）</div>
        <div>
            <a class="tag" href="{{ route('media.index') }}">全部</a>
            <a class="tag" href="{{ route('media.index',['images'=>1]) }}">仅图片</a>
        </div>
    </div>
    @if($items->isEmpty())
        <div class="muted center" style="padding:24px 0;">还没有文件，用上方上传。</div>
    @else
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:12px;">
        @foreach($items as $m)
        <div style="border:1px solid var(--line);border-radius:10px;overflow:hidden;position:relative;">
            @if(str_starts_with((string)$m->mime,'image/'))
                <a href="{{ $m->url() }}" target="_blank"><img src="{{ $m->url() }}" style="width:100%;height:96px;object-fit:cover;display:block;"></a>
            @else
                <a href="{{ $m->url() }}" target="_blank" style="display:flex;align-items:center;justify-content:center;height:96px;background:#f0f0ee;font-size:32px;text-decoration:none;">📄</a>
            @endif
            <div style="padding:6px;">
                <div class="muted" style="font-size:11px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $m->name }}</div>
                <div class="row">
                    <span class="muted" style="font-size:11px;">{{ round($m->size/1024,0) }}KB</span>
                    <form method="POST" action="{{ route('media.delete',$m->id) }}" onsubmit="return confirm('删除该文件？')">@csrf
                        <button style="border:0;background:none;color:var(--danger);cursor:pointer;font-size:12px;">删</button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    <div style="margin-top:12px;">{{ $items->withQueryString()->links() }}</div>
    @endif
</div>
@endsection