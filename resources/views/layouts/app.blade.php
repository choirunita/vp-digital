@php($__u = auth()->user())
@php($initials = collect(preg_split('/\s+/', trim($__u->full_name ?: $__u->username)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title ?? 'VP Digital' }} · VP Digital PCS</title><meta name="theme-color" content="#0B4D2C"><link rel="icon" href="{{ asset('favicon.png') }}?v=1" type="image/png" sizes="512x512"><link rel="preload" href="{{ asset('fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head><body>
<div class="app"><aside class="side">
  <a class="brand" href="{{ route('dashboard') }}" aria-label="VP Digital · Petrokopindo Cipta Selaras"><span class="pcs" title="PT Petrokopindo Cipta Selaras"><img src="{{ asset('img/logo-mark.png') }}" alt="PCS"></span><span class="sep" aria-hidden="true"></span><img class="vp" src="{{ asset('img/vp-logo.svg') }}" alt=""><span class="nm"><b>VP Digital</b><small>Voucher Pembayaran</small></span></a>
  <nav aria-label="Menu utama">
    <span class="lbl">VP Digital</span>
    <a class="{{ request()->routeIs('dashboard') ? 'on' : '' }}" href="{{ route('dashboard') }}"><i class="i i-home"></i><span class="tx">Beranda</span></a>
    <a class="{{ request()->routeIs('vp.*') ? 'on' : '' }}" href="{{ route('vp.index') }}"><i class="i i-list"></i><span class="tx">{{ auth()->user()->role === 'maker' ? 'VP saya' : 'Daftar & tracking VP' }}</span></a>
    @if (in_array(auth()->user()->role, ['maker', 'checker']))
      <a class="{{ request()->routeIs('pcs.*') ? 'on' : '' }}" href="{{ route('pcs.index') }}"><i class="i i-bank"></i><span class="tx">Rekening Pengirim</span>@if ($pendingPcsAccountCount > 0)<span class="badge">{{ $pendingPcsAccountCount }}</span>@endif</a>
    @endif
    @if (in_array(auth()->user()->role, ['checker', 'approver1', 'approver2']))
      <a class="{{ request()->routeIs('approvals.*') ? 'on' : '' }}" href="{{ route('approvals.index') }}"><i class="i i-check-sq"></i><span class="tx">{{ auth()->user()->role === 'checker' ? 'Pemeriksaan VP' : (auth()->user()->role === 'approver1' ? 'Persetujuan VP' : 'Pengesahan VP') }}</span>@if ($pendingApprovalCount > 0)<span class="badge" title="{{ $pendingApprovalCount }} pengajuan baru">{{ $pendingApprovalCount }}</span>@endif</a>
    @endif
    @if (in_array(auth()->user()->role, ['sesdir', 'admin', 'approver1']))
      <a class="{{ request()->routeIs('print.*') ? 'on' : '' }}" href="{{ route('print.index') }}"><i class="i i-printer"></i><span class="tx">Cetak VP</span></a>
    @endif
    <a class="{{ request()->routeIs('vendors.*') ? 'on' : '' }}" href="{{ route('vendors.index') }}"><i class="i i-card"></i><span class="tx">Rekening penerima</span>
      @if ($pendingVendorCount > 0)<span class="badge">{{ $pendingVendorCount }}</span>@endif
    </a>
    @if (in_array(auth()->user()->role, ['admin', 'checker', 'approver1']))
      <a class="{{ request()->routeIs('audit.*') ? 'on' : '' }}" href="{{ route('audit.index') }}"><i class="i i-history"></i><span class="tx">Jejak audit</span></a>
    @endif
    @if (auth()->user()->role === 'admin')
      <span class="lbl">Administrasi</span>
      <a class="{{ request()->routeIs('admin.users.*') ? 'on' : '' }}" href="{{ route('admin.users.index') }}"><i class="i i-users"></i><span class="tx">Pengguna &amp; peran</span></a>
      <a class="{{ request()->routeIs('pcs.*') ? 'on' : '' }}" href="{{ route('pcs.index') }}"><i class="i i-bank"></i><span class="tx">Rekening bank PCS</span></a>
    @endif
    <a class="{{ request()->routeIs('alur') ? 'on' : '' }}" href="{{ route('alur') }}"><i class="i i-map"></i><span class="tx">Alur &amp; panduan</span></a>
    <a class="{{ request()->routeIs('profile.*') ? 'on' : '' }}" href="{{ route('profile.index') }}"><i class="i i-user"></i><span class="tx">Profil saya</span></a>
  </nav>
  <div class="me"><span class="av" aria-hidden="true">{{ $initials }}</span><span class="who"><span class="l hide-m">Masuk sebagai</span><b>{{ auth()->user()->full_name }}</b><small class="r">{{ ucfirst(auth()->user()->role) }} · {{ auth()->user()->title }}</small></span><form method="post" action="{{ route('logout') }}">@csrf<button type="submit" title="Keluar"><i class="i i-logout"></i><span class="sr">Keluar</span></button></form></div>
</aside>
<main class="main">@if(session('ok'))<p class="flash ok">{{ session('ok') }}</p>@endif @if($errors->any())<p class="flash err">{{ $errors->first() }}</p>@endif @yield('content')<footer class="foot">KPK - IT PT Petrokopindo Cipta Selaras © 2026</footer></main></div></body></html>
