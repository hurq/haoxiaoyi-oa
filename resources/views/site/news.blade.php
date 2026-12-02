@extends('layouts.site')
@php $base=rtrim(env('APP_URL','https://oa.fzant.com'),'/'); $title='新闻动态'; $canonical=$base.'/news'; $og_type='website'; @endphp
@section('structured')
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'CollectionPage','name'=>'好小蚁OA 新闻与文章','hasPart'=>$articles->map(fn($a)=>['@type'=>'Article','headline'=>$a->title,'url'=>$base.'/news/'.$a->slug])->values()->all()],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('body')
<section style="background:linear-gradient(180deg,#fafbfc,#fff)">
  <div class="wrap">
    <div class="sh"><div class="tag">新闻中心</div><h1 style="font-size:32px;color:#1f2329">新闻 · 功能 · 教程</h1><p>了解好小蚁OA系统的产品动态与使用指南。</p></div>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-bottom:30px">
      <a class="btn {{ $cat?'':'btn-p' }}" style="padding:8px 18px;font-size:14px" href="{{ url('/news') }}">全部</a>
      @foreach(\App\Models\Article::CATEGORIES as $k=>$v)
        <a class="btn {{ $cat===$k?'btn-p':'btn-g' }}" style="padding:8px 18px;font-size:14px" href="{{ url('/news?cat='.$k) }}">{{ $v }}</a>
      @endforeach
    </div>
    <div class="list-grid">
      @forelse($articles as $a)
      <a class="art" href="{{ url('/news/'.$a->slug) }}">
        <div class="cov">@if($a->cover)<img src="{{ $a->cover }}" alt="{{ $n->title ?? $a->title }}">@else <img src="{{ url('/images/news-default.jpg') }}" alt="{{ $a->title }}">@endif</div>
        <div class="bd"><span class="cat">{{ $a->categoryName() }}</span><h3>{{ $a->title }}</h3><p>{{ $a->summary }}</p><div class="dt">{{ optional($a->published_at)->format('Y-m-d') }}</div></div>
      </a>
      @empty
      <p class="muted" style="grid-column:1/-1;text-align:center;color:#6b7280">暂无文章。</p>
      @endforelse
    </div>
    @if($articles->hasPages())
      @php $cur=$articles->currentPage(); $last=$articles->lastPage(); @endphp
      <div class="pager">
        @if($cur>1)<a href="{{ $articles->previousPageUrl() }}">‹ 上一页</a>@else<span class="dis">上一页</span>@endif
        @for($i=1;$i<=$last;$i++)
          @if($i==$cur)<span class="cur">{{ $i }}</span>@else<a href="{{ $articles->url($i) }}">{{ $i }}</a>@endif
        @endfor
        @if($cur<$last)<a href="{{ $articles->nextPageUrl() }}">下一页 ›</a>@else<span class="dis">下一页</span>@endif
      </div>
    @endif
  </div>
</section>
@endsection
