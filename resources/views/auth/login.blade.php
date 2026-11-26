<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0F5C34">
<title>Masuk · VP Digital PCS</title>
<link rel="icon" href="{{ asset('img/vp-logo.svg') }}" type="image/svg+xml">
<link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="lx-body">
<div class="lx">
  <div class="lx-bg" aria-hidden="true">
    <span class="orb o1"></span><span class="orb o2"></span><span class="orb o3"></span><span class="orb o4"></span>
    <span class="dots"></span><span class="spot"></span>
  </div>

  <main class="lx-frame">
    <div class="lx-card">
      <div class="lx-head">
        <div class="lx-brand">
          <span class="pcs"><img src="{{ asset('img/logo-mark.png') }}" alt="Petrokopindo Cipta Selaras"></span>
          <span class="x" aria-hidden="true"></span>
          <span class="vp"><img src="{{ asset('img/vp-logo.svg') }}" alt=""></span>
        </div>
        <div class="lx-title">
          <h1>VP Digital</h1>
          <p>Pengajuan, pemeriksaan, dan persetujuan voucher pembayaran.</p>
        </div>
      </div>

      <form method="post" action="{{ route('login.store') }}" autocomplete="on">
        @csrf
        @if ($errors->any())<div class="flash err" role="alert">{{ $errors->first() }}</div>@endif
        <label class="field" for="username">Nama pengguna
          <span class="ifield">
            <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" placeholder="Masukkan nama pengguna" required autofocus>
            <i class="i i-user"></i>
          </span>
        </label>
        <label class="field" for="password">Kata sandi
          <span class="ifield">
            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
            <i class="i i-lock"></i>
            <button class="eye" type="button" aria-label="Tampilkan kata sandi" aria-controls="password" aria-pressed="false"><i class="i i-eye"></i><i class="i i-eye-off"></i></button>
          </span>
        </label>
        <button class="lx-btn" type="submit"><span>Masuk</span></button>
      </form>
      <p class="lx-help">Semua aktivitas dicatat dalam jejak audit. Lupa kata sandi? Hubungi Admin.</p>
      <footer class="lx-foot">KPK - IT PT Petrokopindo Cipta Selaras © 2026</footer>
    </div>
  </main>
</div>
<script src="{{ asset('js/login.js') }}"></script>
</body>
</html>
