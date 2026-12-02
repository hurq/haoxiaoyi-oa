@extends('layouts.app')
@section('title','官网内容 · 文章')
@section('content')
<div class="card">
  <div class="row" style="margin-bottom:14px">
    <div><b style="font-size:17px">官网文章</b> <span class="muted">新闻 / 功能 / 引导 / 产品，前台 /news 展示，可被搜索引擎与AI收录</span></div>
    <a class="btn" style="width:auto;padding:8px 18px" href="{{ route('admin.articles.create') }}">+ 新建文章</a>
  </div>
  <form method="GET" class="row" style="gap:10px;margin-bottom:12px;flex-wrap:wrap">
    <select name="cat" class="input" style="width:160px">
      <option value="">全部分类</option>
      @foreach(\App\Models\Article::CATEGORIES as $k=>$v)<option value="{{ $k }}" @if($cat===$k) selected @endif>{{ $v }}</option>@endforeach
    </select>
    <input name="q" class="input" style="width:220px" placeholder="搜索标题" value="{{ $kw }}">
    <button class="btn btn-ghost" style="width:auto;padding:9px 18px">筛选</button>
  </form>
  <table class="list">
    <tr><th>标题</th><th>分类</th><th>状态</th><th>浏览</th><th>更新时间</th><th style="width:180px">操作</th></tr>
    @forelse($articles as $a)
    <tr>
      <td><a href="{{ url('/news/'.$a->slug) }}" target="_blank">{{ $a->title }}</a></td>
      <td>{{ $a->categoryName() }}</td>
      <td>@if($a->published)<span class="pill pill-ok">已发布</span>@else<span class="pill pill-mut">草稿</span>@endif</td>
      <td>{{ $a->view_count }}</td>
      <td class="muted">{{ optional($a->updated_at)->format('Y-m-d H:i') }}</td>
      <td>
        <a class="muted" href="{{ route('admin.articles.edit',$a) }}">编辑</a>
        <form method="POST" action="{{ route('admin.articles.delete',$a) }}" style="display:inline" onsubmit="return confirm('删除该文章？')">
          @csrf<button style="border:0;background:none;color:var(--danger);cursor:pointer">删除</button>
        </form>
      </td>
    </tr>
    @empty
    <tr><td colspan="6" class="muted center">暂无文章，点右上角「新建文章」。</td></tr>
    @endforelse
  </table>
  <div style="margin-top:14px">{{ $articles->links() }}</div>
</div>
@endsection
