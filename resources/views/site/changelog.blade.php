@extends('layouts.site')
@php $base=rtrim(env('APP_URL','https://oa.fzant.com'),'/'); $title='更新日志'; $canonical=$base.'/changelog'; $og_type='article'; $site=$site ?? \App\Models\SiteSetting::current();
$description='好小蚁OA系统版本更新记录与新功能开发动态，持续迭代，让中小企业 OA 越用越顺手。'; @endphp
@section('body')
<section style="background:linear-gradient(180deg,#fafbfc,#fff)">
  <div class="wrap">
    <div class="sh"><div class="tag">更新日志</div><h1 style="font-size:32px;color:#1f2329">持续迭代的{{ $site->seo_site_name }}</h1><p>当前版本 {{ $site->version_default() }}。我们不断打磨考勤、薪资、协作等能力，让中小企业用得越来越省心。</p>
      <div style="margin-top:14px"><a class="btn btn-p" href="{{ url('/download') }}">下载最新版本源码 →</a></div>
    </div>

    <div style="max-width:820px;margin:0 auto">
      @forelse($releases as $r)
        <div style="border-left:3px solid var(--g400);padding:2px 0 22px 22px;position:relative;">
          <span style="position:absolute;left:-9px;top:4px;width:15px;height:15px;border-radius:50%;background:var(--g600);border:3px solid #fff;box-shadow:0 0 0 2px var(--g100)"></span>
          <div style="font-size:13px;color:var(--muted)">{{ optional($r->published_at)->format('Y-m-d') }}</div>
          <a href="{{ url('/news/'.$r->slug) }}" style="font-size:19px;font-weight:800;color:#1f2329">{{ $r->title }}</a>
          <p style="margin-top:6px;color:var(--ink2);font-size:14.5px">{{ $r->summary }}</p>
          @if($r->attachment)
            @php $dl = str_starts_with($r->attachment,'http') ? $r->attachment : url($r->attachment); @endphp
            <div style="margin-top:8px"><a class="btn btn-g" style="width:auto;padding:7px 16px;font-size:13px" href="{{ $dl }}" @if(str_starts_with($r->attachment,'http')) target="_blank" rel="noopener" @endif>⬇️ 下载 {{ $r->title }}</a></div>
          @endif
        </div>
      @empty
        <div style="color:var(--muted)">版本发布记录整理中，敬请期待。</div>
      @endforelse
    </div>

    @if($dev->count())
    <div class="sh" style="margin-top:34px"><h2 style="font-size:24px;color:#1f2329">开发动态</h2></div>
    <div class="list-grid">
      @foreach($dev as $d)
        <a class="art" href="{{ url('/news/'.$d->slug) }}">
          <div class="cov"><img src="{{ url('/images/news-default.jpg') }}" alt="{{ $d->title }}"></div>
          <div class="bd"><span class="cat">开发动态</span><h3>{{ $d->title }}</h3><p>{{ $d->summary }}</p><div class="dt">{{ optional($d->published_at)->format('Y-m-d') }}</div></div>
        </a>
      @endforeach
    </div>
    @endif
  </div>
</section>
@endsection
