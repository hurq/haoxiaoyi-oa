@extends('layouts.app')
@section('title','服务异常')
@section('content')
<div style="max-width:520px;margin:60px auto;text-align:center;">
  <div style="font-size:46px;">🛠️</div>
  <div style="font-size:19px;font-weight:800;margin:10px 0;">服务开小差了</div>
  <div class="muted">系统已记录该异常，请稍后重试；若持续出现请联系管理员。</div>
  <a class="btn" style="max-width:200px;margin:18px auto 0;display:block;" href="/">回工作台</a>
</div>
@endsection
