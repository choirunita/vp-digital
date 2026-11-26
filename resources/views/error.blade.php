@auth
@include('error-app')
@else
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }}</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body><main class="main" style="max-width:720px;margin:0 auto">
<div class="card">
  <h1>{{ $title }}</h1>
  <p style="margin:0">{{ $message }}</p>
  <div class="actions"><a class="btn pri" href="{{ url('/login') }}">Ke halaman masuk</a></div>
</div>
<footer class="foot">KPK - IT PT Petrokopindo Cipta Selaras © 2026</footer>
</main></body></html>
@endauth
