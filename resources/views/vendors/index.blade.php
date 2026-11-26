@extends('layouts.app')

@section('content')
<div class="head">
  <div><span class="crumb">Data master</span><h1>Rekening penerima</h1></div>
  @if(in_array(auth()->user()->role, ['maker', 'admin']))
    <div class="actions">
      <a class="btn pri" href="{{ route('vendors.create') }}"><i class="i i-plus"></i>Daftarkan rekening</a>
      <a class="btn" href="{{ route('vendors.template') }}">Download Template CSV</a>
      <a class="btn" href="{{ route('vendors.index', ['upload' => 1]) }}">Upload CSV</a>
    </div>
  @endif
</div>

<p class="muted">Rekening baru dapat dipakai di VP setelah disetujui Checker.</p>

@if($showUpload && in_array(auth()->user()->role, ['maker', 'admin']))
  <form method="post" action="{{ route('vendors.import') }}" enctype="multipart/form-data" class="card c1">
    @csrf
    <h2>Upload rekening dari CSV</h2>
    <p class="small muted">Gunakan file dari Download Template CSV. Maksimal ukuran file 5 MB.</p>
    <label class="field">File CSV<input type="file" name="csv" accept=".csv,text/csv" required></label>
    <div class="actions"><button class="btn pri" type="submit">Upload &amp; ajukan ke Checker</button><a class="btn" href="{{ route('vendors.index') }}">Batal</a></div>
  </form>
@endif

@if(auth()->user()->role === 'checker')
  <section class="card">
    <div class="head">
      <h2>Menunggu persetujuan · {{ $pending->count() }}</h2>
      @if($pending->isNotEmpty())
        <form id="bulk-vendor-review" method="post" action="{{ route('vendors.review.bulk') }}" class="actions">
          @csrf
          <label class="small"><input id="check-all-vendors" type="checkbox" onchange="document.querySelectorAll('[data-pending-vendor]').forEach((checkbox) => checkbox.checked = this.checked)"> Centang semua</label>
          <button class="btn pri sm" type="submit" onclick="return confirm('Setujui semua rekening yang dicentang?')">Setujui semua</button>
        </form>
      @endif
    </div>

    @forelse($pending as $v)
      <form method="post" action="{{ route('vendors.review', $v->id) }}" class="note">
        @csrf
        <div class="actions"><label class="small"><input form="bulk-vendor-review" type="checkbox" name="ids[]" value="{{ $v->id }}" data-pending-vendor> Pilih</label><b>{{ $v->name }}</b><span>· {{ $v->bank }} {{ $v->account_no }} · a.n. {{ $v->account_name }}</span></div>
        <label class="field">Catatan <input name="note"></label>
        <button class="btn pri sm" name="action" value="setujui">Setujui</button>
        <button class="btn danger sm" name="action" value="tolak">Tolak</button>
      </form>
    @empty
      <p class="muted">Tidak ada pengajuan rekening.</p>
    @endforelse
  </section>
@endif

<section class="card flush"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Penerima</th><th>Kategori</th><th>Bank · rekening</th><th>Atas nama</th><th>Status</th><th>Pengaju</th></tr></thead><tbody>
@forelse($rows as $v)
  <tr><td><a href="{{ route('vendors.show', $v->id) }}"><b>{{ $v->name }}</b></a></td><td>{{ $v->category }}</td><td>{{ $v->bank }} · {{ $v->account_no }}</td><td>{{ $v->account_name }}</td><td><span class="pill">{{ $v->status }}</span></td><td>{{ $v->created_name }}</td></tr>
@empty
  <tr><td colspan="6" class="muted">Belum ada rekening.</td></tr>
@endforelse
</tbody></table></div></section>
@endsection
