@extends('layouts.app', ['title' => 'Rekening bank PCS'])
@php use App\Support\Fmt; @endphp
@section('content')
<div class="head"><div class="t"><span class="crumb">Administrasi</span><h1>Rekening bank PCS (pembayar)</h1></div></div>
<section class="card flush">
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Bank</th><th>No. rekening</th><th>Nama rekening</th><th>Status</th></tr></thead>
    <tbody>@foreach ($rows as $a)
      <tr><td><b>{{ $a->bank }}</b></td><td class="num">{{ $a->account_no }}</td><td>{{ $a->account_name }}</td>
        <td><form method="post" action="{{ url('/admin/rekening-pcs') }}" class="actions">@csrf<input type="hidden" name="id" value="{{ $a->id }}">
          <span class="pill {{ $a->active ? 'st-ok' : 'st-draft' }}">{{ $a->active ? 'Aktif' : 'Nonaktif' }}</span>
          <button class="btn sm" name="active" value="{{ $a->active ? '0' : '1' }}" type="submit">{{ $a->active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form></td></tr>
    @endforeach</tbody>
  </table></div>
</section>
<form method="post" action="{{ url('/admin/rekening-pcs') }}" class="card">
  @csrf
  <h2>Tambah rekening PCS</h2>
  <div class="grid">
    <label class="field" for="b">Bank<select id="b" name="bank">@foreach (Fmt::BANKS as $b)<option>{{ $b }}</option>@endforeach</select></label>
    <label class="field" for="n">No. rekening<input id="n" name="account_no" type="text" inputmode="numeric" required></label>
    <label class="field" for="a">Nama rekening<input id="a" name="account_name" type="text" required value="{{ config('vp.company_name') }}"></label>
  </div>
  <div class="actions"><button class="btn pri" type="submit">Tambah</button></div>
</form>
@endsection
