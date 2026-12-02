@extends('layouts.app')
@section('title','官网内容 · 设置')
@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}">
 @csrf
 <div class="card">
 <div class="label">首页展示</div>
 <div class="field"><label class="label">主标语</label><input class="input" name="home_hero_title" value="{{ $site->home_hero_title }}"></div>
 <div class="field"><label class="label">副标语</label><textarea class="input" name="home_hero_sub" rows="2">{{ $site->home_hero_sub }}</textarea></div>
 <div class="grid" style="grid-template-columns:1fr 1fr">
 <div class="field"><label class="label">顶部角标</label><input class="input" name="home_badge" value="{{ $site->home_badge }}" placeholder="永久免费 · 开放注册"></div>
 <div class="field"><label class="label">主按钮文案</label><input class="input" name="home_cta_text" value="{{ $site->home_cta_text }}" placeholder="立即免费注册"></div>
 </div>
 </div>
 <div class="card">
 <div class="label">SEO / GEO（搜索引擎与 AI 优化）</div>
 <div class="grid" style="grid-template-columns:1fr 1fr">
 <div class="field"><label class="label">站点名称</label><input class="input" name="seo_site_name" value="{{ $site->seo_site_name }}"></div>
 <div class="field"><label class="label">标题后缀</label><input class="input" name="seo_title_suffix" value="{{ $site->seo_title_suffix }}"></div>
 </div>
 <div class="field"><label class="label">默认描述 description</label><textarea class="input" name="seo_description" rows="2">{{ $site->seo_description }}</textarea></div>
 <div class="field"><label class="label">关键词 keywords（逗号分隔）</label><input class="input" name="seo_keywords" value="{{ $site->seo_keywords }}"></div>
 </div>
 <div class="card">
 <div class="label">企业与页脚</div>
 <div class="grid" style="grid-template-columns:1fr 1fr">
 <div class="field"><label class="label">公司名称</label><input class="input" name="organization_name" value="{{ $site->organization_name }}"></div>
 <div class="field"><label class="label">企业官网 URL</label><input class="input" name="organization_url" value="{{ $site->organization_url }}"></div>
 <div class="field"><label class="label">咨询电话</label><input class="input" name="contact_phone" value="{{ $site->contact_phone }}"></div>
 <div class="field"><label class="label">邮箱</label><input class="input" name="contact_email" value="{{ $site->contact_email }}"></div>
 <div class="field" style="grid-column:1/-1"><label class="label">地址</label><input class="input" name="contact_address" value="{{ $site->contact_address }}"></div>
 <div class="field"><label class="label">版权文字</label><input class="input" name="footer_copyright" value="{{ $site->footer_copyright }}"></div>
 <div class="field"><label class="label">ICP 备案号</label><input class="input" name="icp_number" value="{{ $site->icp_number }}"></div>
 <div class="field"><label class="label">ICP 链接</label><input class="input" name="icp_url" value="{{ $site->icp_url }}"></div>
 <div class="field"><label class="label">公安备案号</label><input class="input" name="police_number" value="{{ $site->police_number }}"></div>
 <div class="field" style="grid-column:1/-1"><label class="label">公网安备链接</label><input class="input" name="police_url" value="{{ $site->police_url }}"></div>
 <div class="field" style="grid-column:1/-1"><label class="label">Logo（图片库选择）</label>
 <input class="input" id="sLogo" name="logo_url" value="{{ $site->logo_url }}">
 <button type="button" class="btn btn-ghost" style="width:auto;margin-top:6px;padding:6px 14px" onclick="mediaPicker(function(u){document.getElementById('sLogo').value=u})">从图片库选择</button>
 </div>
 </div>
 </div>
 <div class="card">
 <div class="label">版本与源码下载</div>
 <div class="grid" style="grid-template-columns:1fr 1fr">
 <div class="field"><label class="label">当前版本号</label><input class="input" name="version" value="{{ $site->version }}" placeholder="v1.2.0"></div>
 <div class="field"><label class="label">包大小（展示用）</label><input class="input" name="download_size" value="{{ $site->download_size }}" placeholder="约 6 MB"></div>
 <div class="field" style="grid-column:1/-1"><label class="label">源码下载地址</label><input class="input" name="download_url" value="{{ $site->download_url }}" placeholder="留空=自动使用服务器上的 haoxiaoyi-oa-source.zip；也可填外链或站内路径如 /downloads/xxx.zip">
 <div class="muted" style="font-size:12px;margin-top:4px">历史更新记录请到「新闻 / 文章」中用「更新日志」分类维护；每个版本还可单独填“下载附件”。</div>
 </div>
 </div>
 </div>
 <button class="btn" type="submit">保存官网设置</button>
</form>
@endsection
