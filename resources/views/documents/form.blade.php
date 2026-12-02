@extends('layouts.app')
@section('title', $doc->exists ? '编辑资料' : '新建资料')
@section('content')
<div class="card">
 <form method="POST" enctype="multipart/form-data" action="{{ $doc->exists ? route('documents.update',$doc->id) : route('documents.store') }}">
 @csrf
 <div class="field"><label class="label">标题 *</label><input class="input" name="title" value="{{ old('title',$doc->title) }}" required></div>
 <div class="grid">
 <div class="field"><label class="label">类型</label>
 <select class="input" name="category" id="cat" onchange="toggleSecret()">
 <option value="note" @if($doc->category==='note') selected @endif>资料笔记</option>
 <option value="credential" @if($doc->category==='credential') selected @endif>账号密码</option>
 <option value="file" @if($doc->category==='file') selected @endif>文件</option>
 </select>
 </div>
 <div class="field"><label class="label">备注</label><input class="input" name="remark" value="{{ old('remark',$doc->remark) }}"></div>
 </div>
 <div class="field"><label class="label">内容（富文本编辑）</label>
 <div class="rte-toolbar" style="display:flex;gap:4px;flex-wrap:wrap;background:#f6f7f4;border:1px solid var(--line);border-bottom:0;border-radius:10px 10px 0 0;padding:6px;">
 @foreach([['bold','B'],['italic','I'],['underline','U'],['insertUnorderedList','• 列表'],['insertOrderedList','1. 列表']] as $b)
 <button type="button" class="rte-btn" data-cmd="{{ $b[0] }}" style="border:1px solid var(--line);background:#fff;border-radius:7px;padding:4px 10px;font-size:13px;cursor:pointer;">{{ $b[1] }}</button>
 @endforeach
 <button type="button" class="rte-btn" data-block="h2" style="border:1px solid var(--line);background:#fff;border-radius:7px;padding:4px 10px;font-size:13px;cursor:pointer;">H2</button>
 <button type="button" class="rte-btn" data-block="p" style="border:1px solid var(--line);background:#fff;border-radius:7px;padding:4px 10px;font-size:13px;cursor:pointer;">正文</button>
 <button type="button" class="rte-btn" data-cmd="removeFormat" style="border:1px solid var(--line);background:#fff;border-radius:7px;padding:4px 10px;font-size:13px;cursor:pointer;">清除格式</button>
 </div>
 <div id="rte" contenteditable="true" style="min-height:220px;border:1px solid var(--line);border-radius:0 0 10px 10px;padding:12px;font-size:14px;background:#fff;overflow:auto;">{!! $doc->secret ? '' : ($doc->content ?? '') !!}</div>
 <textarea name="content" id="contentInput" hidden>{!! $doc->secret ? '' : ($doc->content ?? '') !!}</textarea>
 <div class="muted" style="font-size:12px;margin-top:6px;">@if($doc->secret) 敏感内容不回显；留空保存则保持原内容不变。@endif 提交时自动清理危险代码。</div>
 </div>
 <label class="muted" style="font-size:13.5px;"><input type="checkbox" name="secret" value="1" id="secretChk" @if($doc->secret) checked @endif> 敏感（加密存储，仅授权查看）</label>
 <div class="field" style="margin-top:10px;"><label class="label">上传附件</label>
 <input type="hidden" name="file_url" id="file_url">
 <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
 <button type="button" class="btn btn-ghost" style="width:auto;padding:8px 14px;" onclick="mpDocPick()"> 从图片库选</button>
 <label class="btn btn-ghost" style="width:auto;padding:8px 14px;cursor:pointer;position:relative;display:inline-block;"> 上传文件<input type="file" name="file" style="position:absolute;inset:0;opacity:0;cursor:pointer;" onchange="if(this.files[0])document.getElementById('fpreview').textContent=this.files[0].name"></label>
 <span id="fpreview" class="muted" style="font-size:12px;"></span>
 </div>
 </div>
 @if($doc->file_path)<div class="muted" style="font-size:12px;">当前附件：<a href="{{ $doc->file_path }}" target="_blank">{{ $doc->file_name }}</a></div>@endif
 @error('title')<div class="alert alert-error">{{ $message }}</div>@enderror
 @error('file')<div class="alert alert-error">{{ $message }}</div>@enderror
 <div style="margin-top:12px;"><button class="btn" type="submit">保存</button></div>
 </form>
</div>
<script>
function toggleSecret(){
 var c=document.getElementById('cat'), chk=document.getElementById('secretChk');
 if(c.value==='credential') chk.checked=true;
}
document.querySelectorAll('.rte-btn').forEach(function(btn){
 btn.addEventListener('click',function(){
 document.getElementById('rte').focus();
 if(btn.dataset.cmd){ document.execCommand(btn.dataset.cmd,false,null); }
 else if(btn.dataset.block){ document.execCommand('formatBlock',false,btn.dataset.block); }
 });
});
document.getElementById('cat').addEventListener('change',toggleSecret);
function mpDocPick(){
 openMediaPicker(function(u){
 document.getElementById('file_url').value=u;
 var a=document.createElement('a'); a.href=u; a.target='_blank'; a.textContent='已选图片';
 document.getElementById('fpreview').innerHTML=''; document.getElementById('fpreview').appendChild(a);
 });
}
document.querySelector('form').addEventListener('submit',function(){
 document.getElementById('contentInput').value = document.getElementById('rte').innerHTML;
});
</script>
@endsection