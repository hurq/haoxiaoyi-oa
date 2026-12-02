@extends('layouts.app')
@php $isNew = !$a->exists; @endphp
@section('title', $isNew ? '新建文章' : '编辑文章')
@section('content')
<div class="card">
 <div class="row" style="margin-bottom:14px">
 <b style="font-size:17px">{{ $isNew ? '新建官网文章' : '编辑：'.$a->title }}</b>
 <a class="muted" href="{{ route('admin.articles') }}">← 返回列表</a>
 </div>
 <form method="POST" action="{{ $isNew ? route('admin.articles.store') : route('admin.articles.update',$a) }}">
 @csrf
 <div class="grid" style="grid-template-columns:1fr 1fr">
 <div class="field"><label class="label">分类 *</label>
 <select class="input" name="category">
 @foreach(\App\Models\Article::CATEGORIES as $k=>$v)<option value="{{ $k }}" @if(old('category',$a->category)===$k) selected @endif>{{ $v }}</option>@endforeach
 </select>
 </div>
 <div class="field"><label class="label">URL 别名 slug（留空自动生成）</label>
 <input class="input" name="slug" value="{{ old('slug',$a->slug) }}" placeholder="如 haoxiaoyi-oa-free">
 </div>
 </div>
 <div class="field"><label class="label">标题 *</label>
 <input class="input" name="title" value="{{ old('title',$a->title) }}" maxlength="160" required>
 @error('title')<div style="color:var(--danger);font-size:13px">{{ $message }}</div>@enderror
 </div>
 <div class="field"><label class="label">摘要（列表与搜索展示，利于收录）</label>
 <textarea class="input" name="summary" rows="2" maxlength="300">{{ old('summary',$a->summary) }}</textarea>
 </div>
 <div class="field"><label class="label">正文（富文本编辑，保存时自动消毒）</label>
 <div class="rte-toolbar" style="display:flex;gap:4px;flex-wrap:wrap;background:#f6f7f4;border:1px solid var(--line);border-bottom:0;border-radius:10px 10px 0 0;padding:6px;">
 @foreach([['bold','B'],['italic','I'],['underline','U'],['insertUnorderedList','• 列表'],['insertOrderedList','1. 列表']] as $b)
 <button type="button" class="rte-btn" data-cmd="{{ $b[0] }}" style="border:1px solid var(--line);background:#fff;border-radius:7px;padding:4px 10px;font-size:13px;cursor:pointer;">{{ $b[1] }}</button>
 @endforeach
 <button type="button" class="rte-btn" data-block="h2" style="border:1px solid var(--line);background:#fff;border-radius:7px;padding:4px 10px;font-size:13px;cursor:pointer;">小标题</button>
 <button type="button" class="rte-btn" data-block="p" style="border:1px solid var(--line);background:#fff;border-radius:7px;padding:4px 10px;font-size:13px;cursor:pointer;">正文</button>
 <button type="button" class="rte-btn" onclick="cmsInsertImg()" style="border:1px solid var(--line);background:#fff;border-radius:7px;padding:4px 10px;font-size:13px;cursor:pointer;"> 插图</button>
 <button type="button" class="rte-btn" data-cmd="createLink" style="border:1px solid var(--line);background:#fff;border-radius:7px;padding:4px 10px;font-size:13px;cursor:pointer;">🔗 链接</button>
 <button type="button" class="rte-btn" data-cmd="removeFormat" style="border:1px solid var(--line);background:#fff;border-radius:7px;padding:4px 10px;font-size:13px;cursor:pointer;">清除格式</button>
 </div>
 <div id="rte" contenteditable="true" style="min-height:240px;border:1px solid var(--line);border-radius:0 0 10px 10px;padding:12px;font-size:14px;background:#fff;overflow:auto;">{!! old('body',$a->body) !!}</div>
 <textarea name="body" id="bodyInput" hidden>{!! old('body',$a->body) !!}</textarea>
 <div class="muted" style="font-size:12px;margin-top:6px;">工具栏可加粗、列表、小标题、插图、链接；脚本等危险代码会在保存时自动清除。</div>
 </div>
 <div class="grid" style="grid-template-columns:1fr 1fr">
 <div class="field"><label class="label">封面图（图片库）</label>
 <input class="input" name="cover" id="aCover" value="{{ old('cover',$a->cover) }}" placeholder="/storage/... 或 https://">
 <button type="button" class="btn btn-ghost" style="width:auto;margin-top:6px;padding:6px 14px" onclick="mediaPicker(function(u){document.getElementById('aCover').value=u})">从图片库选择</button>
 </div>
 <div class="field"><label class="label">标签（逗号分隔）</label><input class="input" name="tags" value="{{ old('tags',$a->tags) }}"></div>
 </div>
 <div class="field"><label class="label">下载附件（更新日志版本可填下载地址，如 /downloads/xxx.zip 或外链；留空则不显示下载按钮）</label><input class="input" name="attachment" value="{{ old('attachment',$a->attachment) }}" placeholder="/downloads/haoxiaoyi-oa-source.zip 或 https://..."></div>
 <details style="margin:8px 0 14px"><summary class="muted" style="cursor:pointer;font-size:13.5px">SEO 设置（可选）</summary>
 <div class="field" style="margin-top:10px"><label class="label">SEO 标题</label><input class="input" name="seo_title" value="{{ old('seo_title',$a->seo_title) }}" maxlength="160"></div>
 <div class="field"><label class="label">SEO 描述</label><textarea class="input" name="seo_description" rows="2" maxlength="255">{{ old('seo_description',$a->seo_description) }}</textarea></div>
 </details>
 <div class="row" style="margin-bottom:14px">
 <label><input type="checkbox" name="published" value="1" @if(old('published',$a->published)) checked @endif> 立即发布（前台可见并进 sitemap）</label>
 <label style="width:120px"><span class="label" style="margin:0">排序</span><input class="input" type="number" name="sort" value="{{ old('sort',$a->sort ?? 0) }}" style="width:100px"></label>
 </div>
 <button class="btn" type="submit">{{ $isNew ? '保存并发布' : '保存修改' }}</button>
 </form>
</div>
<script>
 document.querySelectorAll('.rte-btn').forEach(function(btn){
 btn.addEventListener('click',function(){
 var r=document.getElementById('rte'); r.focus();
 if(btn.dataset.cmd==='createLink'){ var u=prompt('链接地址：','https://'); if(u) document.execCommand('createLink',false,u); return; }
 if(btn.dataset.cmd){ document.execCommand(btn.dataset.cmd,false,null); }
 else if(btn.dataset.block){ document.execCommand('formatBlock',false,btn.dataset.block); }
 });
 });
 function cmsInsertImg(){ openMediaPicker(function(u){ var r=document.getElementById('rte'); r.focus(); document.execCommand('insertImage',false,u); }); }
 document.querySelector('form').addEventListener('submit',function(){ document.getElementById('bodyInput').value = document.getElementById('rte').innerHTML; });
</script>
@endsection
