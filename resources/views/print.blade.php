@extends('layouts.app', ['title' => 'Cetak VP'])
@php
  use App\Support\Fmt;
  $ready = $rows->where('status', 'DISETUJUI');
  $printed = $rows->where('status', 'DICETAK');
  $S = auth()->user()->role === 'sesdir';
@endphp
@section('content')
<div class="head">
  <div class="t"><span class="crumb">Beranda / Cetak VP</span><h1>VP disetujui Approver 1, siap dicetak</h1></div>
</div>
<section class="kpis">
  <div class="kpi"><span class="ic"><i class="i i-printer"></i></span><span class="small muted">Belum dicetak</span><span class="v">{{ $ready->count() }} VP</span></div>
  <div class="kpi"><span class="ic"><i class="i i-cash"></i></span><span class="small muted">Total nilai belum dicetak</span><span class="v num">{{ Fmt::rupiah($ready->sum('total')) }}</span></div>
  <div class="kpi dark"><span class="ic"><i class="i i-check"></i></span><span class="small muted">Sudah dicetak, di Direktur Utama</span><span class="v">{{ $printed->count() }} VP</span></div>
</section>
<div class="note">Cetak PDF VP yang sudah bertanda tangan pindaian Maker, Checker, dan Approver 1, lalu serahkan ke Direktur Utama untuk tanda tangan basah. Setelah diserahkan, tandai <b>Sudah dicetak</b>.</div>

<form method="post" action="{{ url('/cetak/tandai') }}">
  @csrf
  <div class="bar" style="position:sticky;top:0;bottom:auto" data-selbar hidden>
    <span><b data-selcount>0</b> VP dipilih · total <b class="tot num" data-seltotal style="font-size:18px">Rp 0</b></span>
    <div class="actions">
      <button class="btn" type="submit" formaction="{{ url('/cetak/pdf') }}" formtarget="_blank" style="background:transparent;color:#fff;border-color:#6E9C7F">Cetak VP terpilih</button>
      @if ($S)<button class="btn gold" type="submit" name="action" value="dicetak">Tandai sudah dicetak</button>@endif
    </div>
  </div>
  <section class="card flush">
    <div style="padding:16px 20px 0" class="head"><h2>Siap dicetak · {{ $ready->count() }} VP</h2></div>
    <div class="tbl-wrap"><table class="tbl stack">
      <thead><tr><th><input type="checkbox" data-checkall aria-label="Pilih semua"></th><th>No. registrasi</th><th>Penerima / uraian</th><th class="r">Nominal (Rp)</th><th>Disetujui Approver 1</th><th>Cetak</th></tr></thead>
      <tbody>
      @forelse ($ready as $v)
        <tr>
          <td data-l="Pilih"><input type="checkbox" name="ids[]" value="{{ $v->id }}" data-amount="{{ $v->total }}" aria-label="Pilih {{ $v->reg_no }}"></td>
          <td data-l="No. registrasi"><a href="{{ url('/vp/'.$v->id) }}"><b class="num">{{ $v->reg_no }}</b></a><div class="small muted">{{ $v->pcs_bank }} · {{ $v->ref_no }}</div></td>
          <td data-l="Penerima">{{ $v->kind === 'MASS' ? $v->n_lines.' penerima' : $v->first_name }}<div class="small muted">{{ $v->description }}</div></td>
          <td data-l="Nominal (Rp)" class="r num"><b>{{ Fmt::angka($v->total) }}</b></td>
          <td data-l="Disetujui">{{ Fmt::wib($v->approved_at) }}</td>
          <td data-l=""><div class="actions"><a class="btn sm pri" href="{{ url('/vp/'.$v->id.'/pdf') }}" target="_blank" rel="noopener">Cetak PDF</a></div></td>
        </tr>
      @empty
        <tr><td colspan="6" class="muted">Belum ada VP yang disetujui Approver 1.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </section>
</form>

<form method="post" action="{{ url('/cetak/tandai') }}">
  @csrf
  <section class="card flush">
    <div style="padding:16px 20px 0" class="head"><h2>Sudah dicetak, di Direktur Utama · {{ $printed->count() }} VP</h2>
      @if ($S && $printed->isNotEmpty())<button class="btn sm" type="submit" name="action" value="selesai">Tandai sudah ditandatangani Direktur Utama</button>@endif
    </div>
    <div class="tbl-wrap"><table class="tbl stack">
      <thead><tr><th><span class="sr">Pilih</span></th><th>No. registrasi</th><th>Penerima</th><th class="r">Nominal (Rp)</th><th>Dicetak</th><th>PDF</th></tr></thead>
      <tbody>
      @forelse ($printed as $v)
        <tr><td data-l="Pilih"><input type="checkbox" name="ids[]" value="{{ $v->id }}" aria-label="Pilih {{ $v->reg_no }}"></td>
          <td data-l="No. registrasi"><a href="{{ url('/vp/'.$v->id) }}"><b>{{ $v->reg_no }}</b></a></td>
          <td data-l="Penerima">{{ $v->kind === 'MASS' ? $v->n_lines.' penerima' : $v->first_name }}</td>
          <td data-l="Nominal (Rp)" class="r num">{{ Fmt::angka($v->total) }}</td>
          <td data-l="Dicetak">{{ Fmt::wib($v->printed_at) }} · {{ $v->printed_name }}</td>
          <td data-l=""><a class="btn sm" href="{{ url('/vp/'.$v->id.'/pdf') }}" target="_blank" rel="noopener">Cetak ulang</a></td></tr>
      @empty
        <tr><td colspan="6" class="muted">Belum ada.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </section>
</form>
@endsection
