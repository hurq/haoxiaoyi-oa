@extends('layouts.site')
@php
  $base=rtrim(env('APP_URL','https://oa.fzant.com'),'/');
  $title=$a->seo_title ?: $a->title;
  $description=$a->seo_description ?: ($a->summary ?: \Illuminate\Support\Str::limit(strip_tags($a->body),120));
  $canonical=$base.'/news/'.$a->slug;
  $og_type='article';
  $og_image=$a->cover;
@endphp
@section('structured')
<script type="application/ld+json">{!! json_encode([
 '@context'=>'https://schema.org','@type'=>'Article','headline'=>$a->title,'description'=>$description,
 'url'=>$canonical,'datePublished'=>optional($a->published_at)->toIso8601String(),'dateModified'=>optional($a->updated_at)->toIso8601String(),
 'author'=>['@type'=>'Organization','name'=>$site->organization_name],
 'publisher'=>['@type'=>'Organization','name'=>$site->organization_name,'url'=>$site->organization_url],
 'mainEntityOfPage'=>$canonical,'articleSection'=>$a->categoryName(),
] + ($a->cover ? ['image'=>$a->cover] : []),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[
 ['@type'=>'ListItem','position'=>1,'name'=>'首页','item'=>$base.'/'],
 ['@type'=>'ListItem','position'=>2,'name'=>'新闻','item'=>$base.'/news'],
 ['@type'=>'ListItem','position'=>3,'name'=>$a->title,'item'=>$canonical],
]],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('body')
<section style="background:linear-gradient(180deg,#fafbfc,#fff)">
  <div class="wrap">
    <div class="bc"><a href="{{ url('/') }}">首页</a> › <a href="{{ url('/news') }}">新闻</a> › {{ $a->title }}</div>
    <article class="prose">
      <div class="tag" style="margin-bottom:6px">{{ $a->categoryName() }}</div>
      <h1 style="font-size:30px;color:#1f2329;line-height:1.35">{{ $a->title }}</h1>
      <div class="muted" style="color:#98a2b3;font-size:13px;margin:8px 0 18px">{{ optional($a->published_at)->format('Y-m-d') }} · {{ $a->summary }}</div>
      @if($a->cover)<img src="{{ $a->cover }}" alt="{{ $a->title }}" style="border-radius:14px;margin-bottom:18px">@endif
      <div style="font-size:16px;color:#333">{!! \App\Support\HtmlSanitizer::clean($a->body) !!}</div>
    </article>
    @if($related->count())
    <div style="max-width:820px;margin:44px auto 0">
      <h2 style="font-size:20px;color:#1f2329;margin-bottom:16px">相关文章</h2>
      <div class="list-grid" style="grid-template-columns:repeat(2,1fr)">
        @foreach($related as $r)
        <a class="art" href="{{ url('/news/'.$r->slug) }}">
          <div class="bd"><span class="cat">{{ $r->categoryName() }}</span><h3>{{ $r->title }}</h3></div>
        </a>
        @endforeach
      </div>
    </div>
    @endif
    <div style="text-align:center;margin:40px 0 0"><a class="btn btn-p" href="{{ url('/register') }}">免费注册，立即使用 →</a></div>
  </div>
</section>
@endsection
