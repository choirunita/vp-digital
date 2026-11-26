@extends('layouts.app', ['title' => $title])
@php use App\Support\Fmt; $A1 = auth()->user()->role === 'approver1'; $total = $rows->sum('total'); @endphp
@section('content')
<div class="head">
  <div class="t"><span class="crumb">Beranda / {{ $title }}</span><h1>{{ $A1 ? 'VP menunggu persetujuan Anda' : 'VP menunggu pemeriksaan Anda' }}</h1></div>
</div>
<section class="kpis">
  <div class="kpi"><span class="ic"><i class="i i-file"></i></span><span class="small muted">Jumlah VP</span><span class="v">{{ $rows->count() }}</span></div>
  <div class="kpi"><span class="ic"><i class="i i-cash"></i></span><span class="small muted">Total nilai</span><span class="v num">{{ Fmt::rupiah($total) }}</span></div>
  <div class="kpi dark"><span class="ic"><i class="i i-clock"></i></span><span class="small muted">Tertua menunggu sejak</span><span class="v" style="font-size:20px">{{ $rows->isNotEmpty() ? Fmt::wib($rows->first()->submitted_at, false) : '-' }}</span></div>
</section>

<form method="post" action="{{ url('/persetujuan/massal') }}" id="bulk">
  @csrf
  <div class="bar" style="position:sticky;top:0;bottom:auto;margin-bottom:16px" data-selbar hidden>
    <span><b data-selcount>0</b> VP dipilih · total <b class="tot num" data-seltotal style="font-size:18px">Rp 0</b></span>
    <button class="btn gold" type="submit" data-confirm="Setujui semua VP terpilih?">{{ $A1 ? 'Setujui VP terpilih' : 'Setujui & teruskan VP terpilih' }}</button>
  </div>
  <section class="card flush">
    <div class="tbl-wrap"><table class="tbl stack">
      <thead><tr>
        <th><input type="checkbox" data-checkall aria-label="Pilih semua"></th>
        <th>No. registrasi</th><th>Bank · referensi</th><th>Penerima / uraian</th><th>Jenis</th><th class="r">Nominal (Rp)</th>
        <th>{{ $A1 ? 'Dicek oleh' : 'Diajukan oleh' }}</th><th>{{ $A1 ? 'Approve' : 'Periksa' }}</th>
      </tr></thead>
      <tbody>
      @forelse ($rows as $v)
        <tr>
          <td data-l="Pilih"><input type="checkbox" name="ids[]" value="{{ $v->id }}" data-amount="{{ $v->total }}" aria-label="Pilih {{ $v->reg_no }}"></td>
          <td data-l="No. registrasi"><a href="{{ url('/vp/'.$v->id) }}"><b class="num">{{ $v->reg_no }}</b></a><div class="small muted">{{ Fmt::wib($v->submitted_at) }}</div></td>
          <td data-l="Bank · referensi"><b>{{ $v->pcs_bank }}</b><div class="small muted num">{{ $v->ref_no }}</div></td>
          <td data-l="Penerima">@if ($v->kind === 'MASS')<button type="button" class="linkbtn" data-peek="peek-{{ $v->id }}" aria-expanded="false" aria-controls="peek-{{ $v->id }}"><b>{{ $v->n_lines }} penerima</b> · lihat rincian</button>@else{{ $v->first_name }}@endif<div class="small muted">{{ $v->description }}</div></td>
          <td data-l="Jenis"><span class="pill {{ $v->kind === 'MASS' ? 'st-wait' : 'st-draft' }}">{{ $v->kind === 'MASS' ? 'Massal' : 'Non massal' }}</span></td>
          <td data-l="Nominal (Rp)" class="r num"><b>{{ Fmt::angka($v->total) }}</b></td>
          <td data-l="{{ $A1 ? 'Dicek oleh' : 'Diajukan oleh' }}">{{ $A1 ? $v->checker_name : $v->maker_name }}<div class="small muted">{{ Fmt::wib($A1 ? $v->checked_at : $v->submitted_at) }}</div></td>
          <td data-l=""><div class="actions">
            <button class="btn sm pri" type="submit" formaction="{{ url('/vp/'.$v->id.'/'.($A1 ? 'approver1' : 'checker')) }}" name="action" value="setujui" data-confirm="Setujui {{ $v->reg_no }}?">Setujui</button>
            <a class="btn sm" href="{{ url('/vp/'.$v->id) }}">{{ $A1 ? 'Buka' : 'Periksa' }}</a>
          </div></td>
        </tr>
        @if ($v->kind === 'MASS')
        <tr class="peek-row" id="peek-{{ $v->id }}" hidden><td colspan="8" data-l="">
          <div class="small muted" style="margin-bottom:6px">Rincian penerima {{ $v->reg_no }} · {{ $v->n_lines }} orang · total <b class="num">{{ Fmt::rupiah($v->total) }}</b></div>
          <ol class="peek-list">@foreach ($lines[$v->id] ?? [] as $l)<li><span><b>{{ $l->name }}</b><span class="small muted">{{ $l->bank }} {{ $l->account_no }} · a.n. {{ $l->account_name }}</span></span><span class="num">{{ Fmt::angka($l->amount) }}</span></li>@endforeach</ol>
        </td></tr>
        @endif
      @empty
        <tr><td colspan="8" class="muted">Tidak ada VP yang menunggu. Semua beres.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </section>
</form>
<p class="small muted" style="margin:0">Untuk VP massal, klik "lihat rincian" pada kolom penerima untuk melihat nama, rekening, dan nominal setiap penerima tanpa membuka VP. {{ $A1 ? 'Untuk mengembalikan atau menolak, buka VP lalu isi catatan.' : 'Untuk mengembalikan ke Maker, buka VP lalu isi catatan.' }}</p>
@endsection
