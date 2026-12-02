@php
  $site = $site ?? \App\Models\SiteSetting::current();
  $base = rtrim(env('APP_URL', 'https://oa.fzant.com'), '/');
  $canonical = $canonical ?? $base . request()->getPathInfo();
  $pageTitle = trim(($title ?? $site->seo_site_name) . ' - ' . $site->seo_title_suffix, ' -');
  $desc = $description ?? $site->seo_description_default();
  $authed = \Illuminate\Support\Facades\Auth::check();
@endphp
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#0958d9">
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $desc }}">
<meta name="keywords" content="{{ $site->seo_keywords_default() }}">
<meta name="author" content="{{ $site->organization_name }}">
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:type" content="{{ $og_type ?? 'website' }}">
<meta property="og:site_name" content="{{ $site->seo_site_name }}">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $desc }}">
<meta property="og:url" content="{{ $canonical }}">
@if(!empty($og_image))<meta property="og:image" content="{{ $og_image }}">@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $desc }}">
<link rel="icon" href="{{ $site->logo_url ?: 'data:,' }}">
<script type="application/ld+json">{!! json_encode([
  '@context'=>'https://schema.org',
  '@graph'=>[
    ['@type'=>'Organization','@id'=>$base.'/#org','name'=>$site->organization_name,'url'=>$site->organization_url,'email'=>$site->contact_email,'telephone'=>$site->contact_phone,'address'=>['@type'=>'PostalAddress','streetAddress'=>$site->contact_address,'addressLocality'=>'福州','addressCountry'=>'CN'],'sameAs'=>$site->organization_url],
    ['@type'=>'WebSite','@id'=>$base.'/#website','url'=>$base.'/','name'=>$site->seo_site_name,'publisher'=>['@id'=>$base.'/#org'],'inLanguage'=>'zh-CN'],
  ]
], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
@yield('structured')
<style>
  :root{--g900:#0a2540;--g800:#0e3a66;--g700:#0958d9;--g600:#1677ff;--g500:#4096ff;--g400:#69b1ff;--g300:#91caff;--g100:#e6f4ff;--g50:#f0f7ff;--ink:#1f2329;--ink2:#4e5969;--muted:#6b7280;--line:#e5e6eb;--amber:#d98a1f;--blue:#3b6ea5}
  *{box-sizing:border-box;margin:0;padding:0}
  html{scroll-behavior:smooth}
  body{font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei","Segoe UI",Roboto,Helvetica,Arial,sans-serif;color:var(--ink);background:#fff;line-height:1.75;-webkit-font-smoothing:antialiased}
  a{color:inherit;text-decoration:none}
  img{max-width:100%;display:block}
  .wrap{max-width:1140px;margin:0 auto;padding:0 22px}
  .btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;font-weight:700;border-radius:11px;padding:12px 24px;font-size:15px;border:1px solid transparent;cursor:pointer;transition:.2s;white-space:nowrap}
  .btn-p{background:linear-gradient(135deg,var(--g500),var(--g700));color:#fff;box-shadow:0 8px 22px rgba(90,118,64,.3)}
  .btn-p:hover{transform:translateY(-2px)}
  .btn-g{background:#fff;color:var(--g700);border-color:var(--g100)}
  .btn-g:hover{background:var(--g50);border-color:var(--g300)}
  header{position:sticky;top:0;z-index:100;background:rgba(255,255,255,.9);backdrop-filter:blur(10px);border-bottom:1px solid rgba(0,0,0,.05)}
  .nav{display:flex;align-items:center;height:64px;gap:8px}
  .brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:18px;color:var(--g800)}
  .brand .mk{width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,var(--g500),var(--g700));color:#fff;display:flex;align-items:center;justify-content:center;font-size:19px}
  .brand .mk img{width:100%;height:100%;object-fit:cover;border-radius:10px}
  .nl{display:flex;gap:22px;margin-left:34px}
  .nl a{color:var(--ink2);font-size:14.5px;font-weight:600}
  .nl a:hover,.nl a.on{color:var(--g700)}
  .nr{margin-left:auto;display:flex;gap:9px;align-items:center}
  .nr .btn{padding:8px 18px;font-size:14px}
  section{padding:70px 0}
  .sh{text-align:center;max-width:740px;margin:0 auto 40px}
  .tag{color:var(--g600);font-weight:800;letter-spacing:2px;font-size:13px}
  .sh h1,.sh h2{font-size:32px;color:#1f2329;margin:12px 0}
  .sh p{font-size:16.5px;color:var(--ink2)}
  .feats{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
  .feat{background:#fff;border:1px solid var(--line);border-radius:16px;padding:24px;transition:.2s}
  .feat:hover{transform:translateY(-5px);box-shadow:0 12px 34px rgba(58,74,44,.12)}
  .feat .ico{width:50px;height:50px;border-radius:13px;background:var(--g50);display:flex;align-items:center;justify-content:center;font-size:25px;margin-bottom:12px;color:var(--g600)}
  .feat .ico svg{width:26px;height:26px}
  .feat h3{font-size:17.5px;margin-bottom:7px;color:#1f2329}
  .feat p{font-size:14px;color:var(--muted)}
  .band{background:linear-gradient(135deg,var(--g600),var(--g900));color:#fff;border-radius:22px;padding:46px 26px;text-align:center}
  .band h2{font-size:30px;margin-bottom:10px}
  .band p{opacity:.92;margin-bottom:22px}
  footer{background:#101828;color:#98a2b3;font-size:14px;padding:44px 0 26px}
  footer .fg{display:grid;grid-template-columns:1.5fr 1fr 1fr 1.2fr;gap:28px;margin-bottom:26px}
  footer h5{color:#c9d4e4;font-size:15px;margin-bottom:12px}
  footer a{display:block;color:#98a2b3;padding:4px 0}
  footer a:hover{color:#fff}
  footer .fb{border-top:1px solid #243044;padding-top:18px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;color:#667085;font-size:13px}
  footer .fb a{display:inline;color:#98a2b3}
  .list-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
  .art{border:1px solid var(--line);border-radius:16px;overflow:hidden;background:#fff;transition:.2s;display:flex;flex-direction:column}
  .art:hover{transform:translateY(-4px);box-shadow:0 12px 30px rgba(58,74,44,.12)}
  .art .cov{height:150px;background:linear-gradient(135deg,var(--g100),#dce8f5);display:flex;align-items:center;justify-content:center;font-size:40px}
  .art .cov img{height:100%;width:100%;object-fit:cover}
  .art .bd{padding:16px 18px;flex:1;display:flex;flex-direction:column}
  .art .cat{align-self:flex-start;font-size:12px;background:var(--g50);color:var(--g700);padding:2px 10px;border-radius:999px;margin-bottom:8px;border:1px solid var(--g100)}
  .art h3{font-size:16px;margin-bottom:6px;color:#1f2329;line-height:1.4}
  .art p{font-size:13.5px;color:var(--muted);flex:1}
  .art .dt{font-size:12px;color:#a9b098;margin-top:10px}
  .prose{max-width:820px;margin:0 auto}
  .prose h2{font-size:22px;margin:26px 0 10px;color:#1f2329}
  .prose h3{font-size:18px;margin:20px 0 8px}
  .prose p{margin:12px 0;font-size:16px;color:#333}
  .prose ul,.prose ol{margin:12px 0 12px 24px}
  .prose li{margin:6px 0;font-size:15.5px;color:#333}
  .prose img{border-radius:12px;margin:14px auto}
  .prose a{color:var(--g600);text-decoration:underline}
  .prose a.btn,.band a.btn{text-decoration:none}
  .prose a.btn-p,.band a.btn-p{color:#fff}
  .prose a.btn-g{color:var(--g700)}
  .bc{font-size:13px;color:var(--muted);margin-bottom:16px}
  .bc a:hover{color:var(--g700)}
  /* hero carousel */
  .caro{position:relative;border-radius:22px;overflow:hidden;box-shadow:0 26px 66px rgba(40,55,30,.24);background:#0b1220}
  .caro .track{display:flex;transition:transform .6s cubic-bezier(.4,0,.2,1)}
  .caro .slide{min-width:100%;position:relative;aspect-ratio:16/9}
  .caro .slide img{width:100%;height:100%;object-fit:cover;display:block}
  .caro .cap{position:absolute;left:0;right:0;bottom:0;padding:40px 34px 30px;background:linear-gradient(0deg,rgba(15,20,16,.82),rgba(15,20,16,0));color:#fff}
  .caro .cap h2{font-size:30px;font-weight:850;line-height:1.25;text-shadow:0 2px 12px rgba(0,0,0,.35)}
  .caro .cap p{font-size:15.5px;opacity:.94;margin-top:8px;max-width:560px}
  .caro .nav{position:absolute;top:50%;transform:translateY(-50%);width:44px;height:44px;border-radius:50%;background:rgba(255,255,255,.82);border:0;font-size:20px;color:#1f2329;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 14px rgba(0,0,0,.18)}
  .caro .nav.prev{left:14px}.caro .nav.next{right:14px}
  .caro .dots{position:absolute;bottom:14px;left:50%;transform:translateX(-50%);display:flex;gap:8px}
  .caro .dots i{width:26px;height:5px;border-radius:3px;background:rgba(255,255,255,.5);cursor:pointer;transition:.25s}
  .caro .dots i.on{background:#fff;width:34px}
  .mapwrap{border-radius:18px;overflow:hidden;border:1px solid var(--line);box-shadow:0 16px 44px rgba(58,74,44,.14);height:360px;position:relative;background:var(--g50)}
  .gstep{position:relative;background:#fff;border:1px solid var(--line);border-radius:18px;padding:26px 20px 22px;text-align:center;transition:.2s}
  .gstep:hover{transform:translateY(-5px);box-shadow:0 16px 38px rgba(58,74,44,.14)}
  .gstep .gnum{width:64px;height:64px;border-radius:20px;margin:0 auto 14px;background:linear-gradient(135deg,var(--g500),var(--g700));display:flex;align-items:center;justify-content:center;box-shadow:0 12px 26px rgba(90,118,64,.3)}
  .gstep .gic{color:#fff;display:inline-flex}
  .gstep .gbadge{font-size:11px;letter-spacing:2px;color:var(--g600);font-weight:800;margin-bottom:6px}
  .gstep h3{font-size:17px;color:#1f2329;margin-bottom:8px}
  .gstep p{font-size:13.5px;color:var(--muted)}
  .pager{display:flex;gap:8px;justify-content:center;align-items:center;flex-wrap:wrap;margin-top:28px}
  .pager a,.pager span{min-width:40px;height:40px;padding:0 12px;border-radius:11px;border:1px solid var(--line);background:#fff;color:var(--ink2);display:inline-flex;align-items:center;justify-content:center;font-size:14px;font-weight:600;text-decoration:none}
  .pager a:hover{border-color:var(--g300);color:var(--g700)}
  .pager .cur{background:linear-gradient(135deg,var(--g500),var(--g700));color:#fff;border-color:transparent}
  .pager .dis{color:#c4c9bb;background:#f2f3f5}
  @media(max-width:900px){.caro .cap h2{font-size:22px}.caro .cap p{font-size:13.5px}.caro .cap{padding:28px 20px 22px}}
  @media(max-width:900px){.feats,.list-grid{grid-template-columns:1fr 1fr}.nl{display:none}footer .fg{grid-template-columns:1fr 1fr}}
  @media(max-width:560px){section{padding:46px 0}.feats,.list-grid{grid-template-columns:1fr}.sh h1,.sh h2{font-size:25px}.band h2{font-size:24px}footer .fg{grid-template-columns:1fr}}
  .navtoggle{display:none;border:1px solid var(--line);background:#fff;border-radius:9px;width:40px;height:40px;font-size:20px;line-height:1;cursor:pointer;color:var(--g700);align-items:center;justify-content:center}
  .mmenu{display:none;border-top:1px solid var(--line);margin:0 -22px;padding:6px 22px 14px}
  .mmenu a.mlink{display:block;padding:11px 2px;border-bottom:1px solid var(--line);color:var(--ink2);font-weight:600;font-size:15px;text-decoration:none}
  .mmenu a.mlink.on{color:var(--g700)}
  .mmenu .mbtns{display:flex;gap:10px;margin-top:14px}
  .mmenu .mbtns .btn{flex:1}
  body.nav-open .mmenu{display:block}
  @media(max-width:900px){.navtoggle{display:inline-flex}.nl{display:none}.nr{display:none}}
</style>
</head>
<body>
<header>
  <div class="wrap nav">
    <a class="brand" href="{{ url('/') }}"><span class="mk">@if(!empty($site->logo_url))<img src="{{ $site->logo_url }}">@else 蚁 @endif</span>{{ $site->seo_site_name }}</a>
    <nav class="nl">
      <a href="{{ url('/') }}" class="{{ request()->is('/')?'on':'' }}">首页</a>
      <a href="{{ url('/features') }}" class="{{ request()->is('features')?'on':'' }}">功能介绍</a>
      <a href="{{ url('/guide') }}" class="{{ request()->is('guide')?'on':'' }}">使用指南</a>
      <a href="{{ url('/pricing') }}" class="{{ request()->is('pricing')?'on':'' }}">免费与下载</a>
      <a href="{{ url('/changelog') }}" class="{{ request()->is('changelog')?'on':'' }}">更新日志</a>
      <a href="{{ url('/news') }}" class="{{ request()->is('news*')?'on':'' }}">新闻动态</a>
      <a href="{{ url('/about') }}" class="{{ request()->is('about')?'on':'' }}">关于</a>
    </nav>
    <div class="nr">
      @if($authed)
        <a class="btn btn-p" href="{{ url('/dashboard') }}">进入工作台</a>
      @else
        <a class="navlink-2" href="{{ url('/join') }}" style="font-size:14px;color:var(--ink2);font-weight:600;margin-right:6px;">员工加入</a>
        <a class="btn btn-g" href="{{ url('/login') }}">登录</a>
        <a class="btn btn-p" href="{{ url('/register') }}">免费注册</a>
      @endif
    </div>
    <button class="navtoggle" aria-label="菜单" onclick="document.body.classList.toggle('nav-open')">☰</button>
  </div>
  <div class="wrap">
    <div class="mmenu" id="mmenu">
      <a class="mlink {{ request()->is('/')?'on':'' }}" href="{{ url('/') }}">首页</a>
      <a class="mlink {{ request()->is('features')?'on':'' }}" href="{{ url('/features') }}">功能介绍</a>
      <a class="mlink {{ request()->is('guide')?'on':'' }}" href="{{ url('/guide') }}">使用指南</a>
      <a class="mlink {{ request()->is('pricing')?'on':'' }}" href="{{ url('/pricing') }}">免费与下载</a>
      <a class="mlink {{ request()->is('changelog')?'on':'' }}" href="{{ url('/changelog') }}">更新日志</a>
      <a class="mlink {{ request()->is('news*')?'on':'' }}" href="{{ url('/news') }}">新闻动态</a>
      <a class="mlink {{ request()->is('about')?'on':'' }}" href="{{ url('/about') }}">关于</a>
      @if($authed)
        <div class="mbtns"><a class="btn btn-p" href="{{ url('/dashboard') }}">进入工作台</a></div>
      @else
        <div class="mbtns">
          <a class="btn btn-g" href="{{ url('/login') }}">登录</a>
          <a class="btn btn-p" href="{{ url('/register') }}">免费注册</a>
        </div>
        <a class="mlink" style="border:0;text-align:center;padding-top:12px" href="{{ url('/join') }}">已有企业？作为员工加入 →</a>
      @endif
    </div>
  </div>
</header>
<script>document.querySelectorAll('#mmenu a').forEach(function(a){a.addEventListener('click',function(){document.body.classList.remove('nav-open');});});</script>

@yield('body')

<footer>
  <div class="wrap">
    <div class="fg">
      <div>
        <a class="brand" href="{{ url('/') }}" style="color:#c9d4e4"><span class="mk">@if(!empty($site->logo_url))<img src="{{ $site->logo_url }}">@else 蚁 @endif</span>{{ $site->seo_site_name }}</a>
        <p style="margin-top:14px;max-width:300px">{{ $site->seo_description_default() }}</p>
      </div>
      <div>
        <h5>产品</h5>
        <a href="{{ url('/features') }}">功能介绍</a>
        <a href="{{ url('/guide') }}">使用指南</a>
        <a href="{{ url('/pricing') }}">免费与下载</a>
        <a href="{{ url('/changelog') }}">更新日志</a>
        <a href="{{ url('/news') }}">新闻动态</a>
      </div>
      <div>
        <h5>开始使用</h5>
        <a href="{{ url('/register') }}">免费注册</a>
        <a href="{{ url('/download') }}">下载源码</a>
        <a href="{{ url('/join') }}">员工加入企业</a>
        <a href="{{ url('/login') }}">登录</a>
        <a href="{{ url('/about') }}">关于我们</a>
      </div>
      <div>
        <h5>帮助 · {{ $site->organization_name }}</h5>
        <a href="{{ url('/guide') }}">使用指南</a>
        <a href="tel:{{ $site->contact_phone }}">电话 {{ $site->contact_phone }}</a>
        <a href="mailto:{{ $site->contact_email }}">{{ $site->contact_email }}</a>
        <a href="{{ url('/terms') }}">服务条款</a>
        <a href="{{ url('/privacy') }}">隐私政策</a>
      </div>
    </div>
    <div class="fb">
      <span>{{ $site->footer_copyright }}
        @if($site->icp_number)　<a href="{{ $site->icp_url }}" target="_blank" rel="noopener">{{ $site->icp_number }}</a>@endif
        @if($site->police_number)　<a href="{{ $site->police_url }}" target="_blank" rel="noopener">{{ $site->police_number }}</a>@endif
        @if($site->organization_url)　<a href="{{ $site->organization_url }}" target="_blank" rel="noopener">好小蚁科技</a>@endif
      </span>
      <span class="maps">
        <a href="{{ url('/sitemap.xml') }}">站点地图 XML</a> ·
        <a href="{{ url('/sitemap.txt') }}">TXT</a> ·
        <a href="{{ url('/sitemap.json') }}">JSON</a> ·
        <a href="{{ url('/llms.txt') }}">LLMs.txt</a>
      </span>
    </div>
  </div>
</footer>
</body>
</html>
