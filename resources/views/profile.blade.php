@extends('layouts.app', ['title' => 'Profil saya'])
@php use App\Support\Fmt; $user = auth()->user(); @endphp
@section('content')
<div class="head"><div class="t"><span class="crumb">Profil saya</span><h1>{{ $user->full_name }}</h1><span class="muted">{{ $user->username }} · {{ Fmt::ROLES[$user->role] }}{{ $user->title ? ' · '.$user->title : '' }}</span></div></div>
<div class="cols">
  <form method="post" action="{{ url('/profil/kata-sandi') }}" class="card c1">
    @csrf
    <h2>Ganti kata sandi</h2>
    @if ($user->must_change_pw)<div class="note">Anda memakai kata sandi sementara. Ganti sekarang untuk melanjutkan.</div>@endif
    @if ($error)<div class="flash err" role="alert">{{ $error }}</div>@endif
    <label class="field" for="o">Kata sandi lama<input id="o" name="old_pw" type="password" autocomplete="current-password" required></label>
    <label class="field" for="n">Kata sandi baru (min. 8 karakter, huruf dan angka)<input id="n" name="new_pw" type="password" autocomplete="new-password" required minlength="8"></label>
    <label class="field" for="n2">Ulangi kata sandi baru<input id="n2" name="new_pw2" type="password" autocomplete="new-password" required minlength="8"></label>
    <button class="btn pri" type="submit">Simpan kata sandi</button>
  </form>
  @if (in_array($user->role, ['maker', 'checker', 'approver1']))
  <form method="post" action="{{ url('/profil/tanda-tangan') }}" enctype="multipart/form-data" class="card c1">
    @csrf
    <h2>Pindaian tanda tangan</h2>
    <p class="small muted" style="margin:0">Dibubuhkan otomatis pada PDF VP saat Anda {{ $user->role === 'maker' ? 'mengajukan' : 'menyetujui' }}. Unggah tanda tangan Anda sendiri: gambar PNG (latar transparan atau putih), maks 2 MB. Hanya Anda dan Admin yang dapat melihat berkas ini.</p>
    <div style="background:#fff;border:1px dashed var(--line2);border-radius:8px;height:110px;display:flex;align-items:center;justify-content:center">
      @if ($user->signature_path)<img src="{{ url('/ttd/'.$user->id) }}?v={{ urlencode($user->signature_path) }}" alt="Tanda tangan saat ini" style="max-height:96px;max-width:100%">@else<span class="muted small">Belum ada. PDF akan menampilkan tulisan "disetujui secara elektronik".</span>@endif
    </div>
    <input type="file" name="signature" accept=".png,.jpg,.jpeg" required aria-label="Berkas tanda tangan">
    <button class="btn" type="submit">Unggah tanda tangan</button>
  </form>
  @endif
</div>
@endsection
