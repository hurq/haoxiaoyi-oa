@extends('layouts.app')
@section('title', $document->title)
@section('content')
<div class="card">
    <div class="row" style="margin-bottom:6px;">
        <div style="font-size:18px;font-weight:800;">{{ $document->title }}</div>
        <div style="display:flex;gap:6px;">
            <a class="btn btn-ghost" style="width:auto;padding:5px 12px;font-size:13px;" href="{{ route('documents.edit',$document->id) }}">编辑</a>
            <form method="POST" action="{{ route('documents.delete',$document->id) }}" onsubmit="return confirm('确定删除？')">@csrf
                <button class="btn btn-ghost" style="width:auto;padding:5px 12px;font-size:13px;color:var(--danger);">删除</button>
            </form>
        </div>
    </div>
    <div class="muted" style="font-size:13px;">
        类型：{{ ['note'=>'资料','credential'=>'账号密码','file'=>'文件'][$document->category] }}
        @if($document->secret)· <span class="pill pill-warn">🔒 已加密</span>@endif
        · 创建人：{{ optional($document->owner)->name ?: '—' }}
        · 更新：{{ $document->updated_at->format('Y-m-d H:i') }}
    </div>
    @if($document->remark)<div class="muted" style="font-size:13px;margin-top:4px;">{{ $document->remark }}</div>@endif
</div>

@if($document->content || $document->secret)
<div class="card">
    <div class="row" style="margin-bottom:8px;">
        <div class="label" style="margin:0;">内容</div>
        @if($document->secret)
        <button class="btn" id="revealBtn" style="width:auto;padding:6px 16px;font-size:13px;" onclick="reveal()">🔒 点击显示</button>
        @endif
    </div>
    @if($document->secret)
    <div id="contentBox" style="display:none;background:var(--green-50);padding:12px;border-radius:10px;font-size:13.5px;overflow:auto;border:1px solid var(--green-100);"></div>
    <div id="contentMask" style="background:#f3f4f6;padding:12px;border-radius:10px;color:#6b7280;font-size:13px;">
        内容已加密，点击"显示"后可见；本次查看将记入操作日志。
    </div>
    @else
    <div class="rich" style="background:#fafaf7;padding:12px;border-radius:10px;font-size:14px;overflow:auto;">{!! $content !!}</div>
    @endif
</div>
@endif

@if($document->file_path)
<div class="card">
    <div class="label">附件（在线预览）</div>
    @php $mime = $document->file_mime; $url = $document->file_path; $size = round(($document->file_size ?? 0)/1024,1).' KB'; @endphp
    @if(str_starts_with((string)$mime,'image/'))
        <a href="{{ $url }}" target="_blank"><img src="{{ $url }}" style="max-width:100%;border-radius:10px;border:1px solid var(--line);"></a>
    @elseif(str_contains((string)$mime,'pdf'))
        <object data="{{ $url }}" type="application/pdf" width="100%" height="520px"><p>无法内嵌，<a href="{{ $url }}">点此打开</a></p></object>
    @else
        <div class="muted" style="font-size:13px;">{{ $mime }} · {{ $size }}</div>
    @endif
    <div style="margin-top:8px;"><a href="{{ $url }}" target="_blank" style="font-size:13px;">📥 打开/下载附件（{{ $size }}）</a></div>
</div>
@endif
<style>.rich p{margin:0 0 8px;} .rich ul,.rich ol{margin:0 0 8px 22px;} .rich img{max-width:100%;} .rich h2{font-size:17px;} .rich table{border-collapse:collapse;} .rich td,.rich th{border:1px solid #ddd;padding:4px 8px;}</style>
<script>
function reveal(){
  fetch(@json(route('documents.reveal',$document->id)), {headers:{'Accept':'application/json'}})
   .then(r=>r.json()).then(j=>{
     if(j.code!==0) return alert('失败');
     document.getElementById('contentBox').innerHTML = j.data.content || '（无内容）';
     document.getElementById('contentBox').style.display='block';
     document.getElementById('contentMask').style.display='none';
     document.getElementById('revealBtn').textContent='已显示 ✓';
   });
}
</script>
@endsection
