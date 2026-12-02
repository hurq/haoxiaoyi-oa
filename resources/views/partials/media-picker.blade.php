{{-- 全局图片/视频库选择器组件：调用 openMediaPicker(cb, {usage}) --}}
<div id="mpMask" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;">
 <div style="position:absolute;left:50%;top:6%;transform:translateX(-50%);width:min(720px,94vw);max-height:86vh;background:#fff;border-radius:14px;display:flex;flex-direction:column;overflow:hidden;">
 <div style="padding:12px 16px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;">
 <b> 图片库</b>
 <div style="display:flex;gap:8px;align-items:center;">
 <label style="border:1px solid var(--green-200);background:var(--green-50);color:var(--green-700);border-radius:8px;padding:5px 12px;font-size:13px;cursor:pointer;position:relative;display:inline-block;">
 上传新图<input id="mpFile" type="file" accept="image/*" style="position:absolute;inset:0;opacity:0;cursor:pointer;">
 </label>
 <button onclick="mpClose()" style="border:0;background:#f3f4f6;border-radius:8px;padding:5px 12px;cursor:pointer;">关闭</button>
 </div>
 </div>
 <div id="mpBody" style="flex:1;overflow:auto;padding:12px;display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:10px;">
 <div class="muted" style="grid-column:1/-1;">加载中…</div>
 </div>
 </div>
</div>
<script>
window.__mpCb=null;
function mpLoad(){
 fetch('/media/browse?images=1',{headers:{'Accept':'application/json'}}).then(r=>r.json()).then(j=>{
 const box=document.getElementById('mpBody');
 if(!j.data||!j.data.length){ box.innerHTML='<div class="muted" style="grid-column:1/-1;">图片库为空，点右上“上传新图”。</div>'; return; }
 box.innerHTML=j.data.map(m=>`<div data-url="${m.url}" style="border:1px solid var(--line);border-radius:10px;overflow:hidden;cursor:pointer;" onclick="mpPick('${m.url}')">
 <img src="${m.thumb||m.url}" style="width:100%;height:82px;object-fit:cover;display:block;">
 <div style="padding:4px;font-size:11px;color:#6b7280;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${m.name}</div></div>`).join('');
 });
}
function openMediaPicker(cb){ window.__mpCb=cb; document.getElementById('mpMask').style.display='block'; mpLoad(); }
function mediaPicker(cb){ return openMediaPicker(cb); }  // 兼容别名：多处 onclick 使用 mediaPicker()
function mpPick(url){ document.getElementById('mpMask').style.display='none'; if(window.__mpCb) window.__mpCb(url); }
function mpClose(){ document.getElementById('mpMask').style.display='none'; }
document.addEventListener('change',function(e){
 if(e.target && e.target.id==='mpFile' && e.target.files[0]){
 const fd=new FormData(); fd.append('file',e.target.files[0]); fd.append('usage','media');
 fd.append('_token', document.querySelector('meta[name=csrf-token]').content);
 fetch('/media/upload',{method:'POST',body:fd,headers:{'Accept':'application/json'}}).then(r=>r.json()).then(j=>{
 if(j.code===0){ mpLoad(); } else alert('上传失败');
 });
 e.target.value='';
 }
});
</script>
