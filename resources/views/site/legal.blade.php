@extends('layouts.site')
@php $base=rtrim(env('APP_URL','https://oa.fzant.com'),'/'); $title=$a->title; $canonical=$base.'/'.($a->slug==='privacy-policy'?'privacy':'terms'); $og_type='article';
$description=($a->summary ?: $a->title.' — '.$site->seo_site_name); @endphp
@section('body')
<section style="background:linear-gradient(180deg,#fafbfc,#fff)">
  <div class="wrap">
    <div class="sh"><div class="tag">{{ $site->seo_site_name }}</div><h1 style="font-size:30px;color:#1f2329">{{ $a->title }}</h1>
      <p>更新日期：{{ optional($a->updated_at)->format('Y年m月d日') ?: date('Y年m月d日') }}</p></div>
    <div class="prose">
      @if(trim((string)$a->body))
        {!! $a->body !!}
      @else
        <p>本页面内容正在整理中。{{ $site->seo_site_name }}由 {{ $site->organization_name }} 运营，面向中小企业提供考勤、薪资、审批、员工管理等在线办公服务。</p>
        <p>如需了解详情，请联系 {{ $site->contact_phone }} 或 {{ $site->contact_email }}。</p>
      @endif
    </div>
    <div style="text-align:center;margin-top:24px"><a class="btn btn-g" href="{{ url('/') }}">返回首页</a></div>
  </div>
</section>
@endsection
