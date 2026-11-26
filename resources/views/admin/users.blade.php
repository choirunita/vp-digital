@extends('layouts.app', ['title' => 'Pengguna dan peran'])
@php use App\Support\Fmt; @endphp
@section('content')
<div class="head"><div class="t"><span class="crumb">Administrasi</span><h1>Pengguna dan peran</h1></div></div>

@if ($tempPw)
<div class="flash warn" role="status">Kata sandi sementara untuk <b>{{ $tempPw['username'] }}</b>: <b class="num">{{ $tempPw['pw'] }}</b> — sampaikan langsung ke pengguna. Pengguna wajib menggantinya saat pertama masuk. Kata sandi ini tidak ditampilkan lagi.</div>
@endif

<section class="card flush">
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Nama pengguna</th><th>Nama lengkap · jabatan · peran · status · ttd pindaian</th><th>Aksi</th></tr></thead>
    <tbody>
    @foreach ($rows as $r)
      <tr>
        <td><b>{{ $r->username }}</b></td>
        <td colspan="2">
          <form method="post" action="{{ url('/admin/pengguna/'.$r->id) }}" class="actions" id="f{{ $r->id }}">
            @csrf
            <label class="sr" for="fn{{ $r->id }}">Nama lengkap</label><input id="fn{{ $r->id }}" name="full_name" type="text" value="{{ $r->full_name }}" style="width:190px">
            <label class="sr" for="ti{{ $r->id }}">Jabatan</label><input id="ti{{ $r->id }}" name="title" type="text" value="{{ $r->title }}" style="width:160px">
            <label class="sr" for="ro{{ $r->id }}">Peran</label><select id="ro{{ $r->id }}" name="role" style="width:130px">@foreach (Fmt::ROLES as $k => $lbl)<option value="{{ $k }}" @selected($r->role === $k)>{{ $lbl }}</option>@endforeach</select>
            <label class="sr" for="ac{{ $r->id }}">Aktif</label><select id="ac{{ $r->id }}" name="active" style="width:100px"><option value="1" @selected($r->active)>Aktif</option><option value="0" @selected(! $r->active)>Nonaktif</option></select>
            <span class="small muted" style="width:90px">{{ $r->signature_path ? 'Ttd: ada' : 'Ttd: —' }}</span>
            <button class="btn sm pri" type="submit">Simpan</button>
            <button class="btn sm" type="submit" name="action" value="reset" data-confirm="Buat kata sandi sementara baru untuk {{ $r->username }}?">Reset sandi</button>
          </form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</section>

<form method="post" action="{{ url('/admin/pengguna') }}" class="card">
  @csrf
  <h2>Tambah pengguna</h2>
  <div class="grid">
    <label class="field" for="nu">Nama pengguna<input id="nu" name="username" type="text" required pattern="[a-z0-9._\-]{3,30}" placeholder="budi.santoso"></label>
    <label class="field" for="nf">Nama lengkap<input id="nf" name="full_name" type="text" required></label>
    <label class="field" for="nt">Jabatan<input id="nt" name="title" type="text" placeholder="Manager Keuangan"></label>
    <label class="field" for="nr">Peran<select id="nr" name="role">@foreach (Fmt::ROLES as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select></label>
  </div>
  <div class="actions"><button class="btn pri" type="submit">Tambah &amp; buat kata sandi sementara</button></div>
</form>

<section class="card">
  <h2>Hak akses per peran</h2>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Hak</th><th>Maker</th><th>Checker</th><th>Approver 1</th><th>Approver 2</th><th>Sesdir</th><th>Admin</th><th>Guest</th></tr></thead>
    <tbody>
      <tr><td>Buat, unggah, ajukan, perbaiki VP</td><td>Ya</td><td>—</td><td>—</td><td>—</td><td>—</td><td>—</td><td>—</td></tr>
      <tr><td>Ajukan registrasi / perubahan rekening</td><td>Ya</td><td>—</td><td>—</td><td>—</td><td>—</td><td>Ya</td><td>—</td></tr>
      <tr><td>Setujui registrasi / perubahan rekening</td><td>—</td><td>Ya</td><td>—</td><td>—</td><td>—</td><td>—</td><td>—</td></tr>
      <tr><td>Periksa VP, kembalikan dengan catatan</td><td>—</td><td>Ya</td><td>—</td><td>—</td><td>—</td><td>—</td><td>—</td></tr>
      <tr><td>Setujui, kembalikan, tolak VP</td><td>—</td><td>—</td><td>Ya</td><td>—</td><td>—</td><td>—</td><td>—</td></tr>
      <tr><td>Unduh dan cetak PDF bertanda tangan</td><td>VP sendiri</td><td>Ya</td><td>Ya</td><td>Ya</td><td>Ya</td><td>Ya</td><td>Tersamar</td></tr>
      <tr><td>Tandai dicetak / ditandatangani Direktur Utama</td><td>—</td><td>—</td><td>—</td><td>—</td><td>Ya</td><td>—</td><td>—</td></tr>
      <tr><td>Tracking dan riwayat VP</td><td>VP sendiri</td><td>Ya</td><td>Ya</td><td>Ya</td><td>Ya</td><td>Ya</td><td>Ya</td></tr>
      <tr><td>Jejak audit seluruh aplikasi</td><td>—</td><td>Ya</td><td>Ya</td><td>—</td><td>—</td><td>Ya</td><td>—</td></tr>
      <tr><td>Kelola pengguna, peran, rekening PCS</td><td>—</td><td>—</td><td>—</td><td>—</td><td>—</td><td>Ya</td><td>—</td></tr>
    </tbody>
  </table></div>
  <p class="small muted" style="margin:0">Admin sengaja tidak dapat menyetujui VP atau mengubah jejak audit, agar pemisahan tugas terjaga.</p>
</section>
@endsection
