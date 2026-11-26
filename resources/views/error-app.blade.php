@extends('layouts.app', ['title' => $title])
@section('content')
<div class="card">
  <h1>{{ $title }}</h1>
  <p style="margin:0">{{ $message }}</p>
  <div class="actions"><a class="btn" href="{{ url('/vp') }}">Daftar VP</a><a class="btn pri" href="{{ url('/') }}">Ke beranda</a></div>
</div>
@endsection
