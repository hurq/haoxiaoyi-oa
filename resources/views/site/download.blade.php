@extends('layouts.site')
@php $base=rtrim(env('APP_URL','https://oa.fzant.com'),'/'); $title='源码下载'; $canonical=$base.'/download'; $og_type='article'; $site=$site ?? \App\Models\SiteSetting::current();
$description='免费下载好小蚁OA系统完整源码，含 Laravel 项目、数据库迁移、初始化数据与自动化测试，支持自行安装部署与二次开发。'; @endphp
@section('body')
<section style="background:linear-gradient(180deg,#fafbfc,#fff)">
 <div class="wrap">
 <div class="sh"><div class="tag">开源交付</div><h1 style="font-size:32px;color:#1f2329">{{ $site->seo_site_name }} 源码下载</h1><p>需要私有部署或二次开发？免费下载完整源码，开箱即可在你的服务器上运行。</p></div>

 <div style="max-width:680px;margin:0 auto;background:#fff;border:1px solid var(--line);border-radius:20px;padding:30px;box-shadow:0 18px 46px rgba(58,74,44,.12)">
 <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
 <div><b style="font-size:18px;color:#1f2329">{{ $site->seo_site_name }} 源码包</b><div style="color:var(--muted);font-size:13.5px;margin-top:4px">版本 {{ $rel ?? $site->version_default() }} · {{ $site->download_size ?: '约 6 MB' }} · Laravel 11 / PHP 8.1+ / MySQL</div></div>
 <a class="btn btn-p" href="{{ url('/download/file') }}"> 立即下载</a>
 </div>

 <div style="margin-top:22px;font-size:14.5px;color:var(--ink2);line-height:2">
 <div> 完整 Laravel 项目源码（app / routes / resources / config）</div>
 <div> 全部数据库迁移与初始化数据（含角色权限、假种、部门）</div>
 <div>🧪 100+ 自动化测试用例，交付即全绿</div>
 <div>🔐 HTTPS 部署方案与宝塔/Nginx 上线说明</div>
 <div> 规范化 REST API，便于对接公众号 / 小程序 / 企业微信</div>
 <div> 牛油果绿 H5 自适应界面，品牌可自定义</div>
 </div>

 <div style="margin-top:20px;background:var(--g50);border:1px solid var(--g100);border-radius:12px;padding:14px;font-size:13.5px;color:var(--ink2)">
 💡 也可 <a href="{{ url('/register') }}" style="font-weight:700">免费注册在线版</a>，无需部署、即刻使用；下载源码后可自由私有化部署。查看 <a href="{{ url('/changelog') }}" style="font-weight:700">更新日志 →</a>
 </div>
 </div>
 </div>
</section>
@endsection
