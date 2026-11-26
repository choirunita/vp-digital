@extends('layouts.app')
@section('content')
@php($n = fn($s) => $stats->get($s)->count ?? 0) @php($t = fn($s) => $stats->get($s)->total ?? 0)
@php($statusClasses = ['DRAFT' => 'st-draft', 'DIAJUKAN' => 'st-wait', 'DIPERIKSA' => 'st-wait', 'DIKEMBALIKAN' => 'st-return', 'DISETUJUI' => 'st-ok', 'DICETAK' => 'st-done', 'SELESAI' => 'st-done', 'DITOLAK' => 'st-reject'])
@php($statusLabels = ['DRAFT' => 'Draft', 'DIAJUKAN' => 'Menunggu Checker', 'DIPERIKSA' => 'Menunggu Approver 1', 'DISETUJUI' => 'Disetujui · siap cetak', 'DICETAK' => 'Dicetak', 'SELESAI' => 'Selesai', 'DIKEMBALIKAN' => 'Dikembalikan', 'DITOLAK' => 'Ditolak'])
<div class="head"><div class="t"><span class="crumb">Beranda</span><h1>Selamat datang, {{ $user->full_name }}</h1></div>@if($user->role === 'maker')<form method="post" action="{{ route('vp.create') }}" class="actions">@csrf<button class="btn" name="kind" value="MASS"><i class="i i-plus"></i>VP massal</button><button class="btn pri" name="kind" value="SINGLE"><i class="i i-plus"></i>VP non massal</button></form>@endif</div>
<section class="kpis">
  <a class="kpi" href="{{ route('vp.index') }}"><span class="ic gold"><i class="i i-clock"></i></span><span class="go"><i class="i i-arrow"></i></span><span class="small muted">Menunggu Checker</span><span class="v">{{ $n('DIAJUKAN') }} VP</span><span class="small muted num">Rp {{ number_format($t('DIAJUKAN'),0,',','.') }}</span></a>
  <a class="kpi" href="{{ route('vp.index') }}"><span class="ic"><i class="i i-shield"></i></span><span class="go"><i class="i i-arrow"></i></span><span class="small muted">Menunggu Approver 1</span><span class="v">{{ $n('DIPERIKSA') }} VP</span><span class="small muted num">Rp {{ number_format($t('DIPERIKSA'),0,',','.') }}</span></a>
  <a class="kpi" href="{{ route('vp.index') }}"><span class="ic ok"><i class="i i-printer"></i></span><span class="go"><i class="i i-arrow"></i></span><span class="small muted">Disetujui, siap cetak</span><span class="v">{{ $n('DISETUJUI') }} VP</span><span class="small muted num">Rp {{ number_format($t('DISETUJUI'),0,',','.') }}</span></a>
  <a class="kpi dark" href="{{ route('vp.index') }}"><span class="ic"><i class="i i-undo"></i></span><span class="go"><i class="i i-arrow"></i></span><span class="small muted">Dikembalikan ke Maker</span><span class="v">{{ $n('DIKEMBALIKAN') }} VP</span><span class="small muted">Draft: {{ $n('DRAFT') }}</span></a>
</section>
@if($drafts->isNotEmpty())
<section class="card flush"><div style="padding:16px 20px 0" class="head"><h2>Draft dan VP dikembalikan</h2><a href="{{ route('vp.index') }}">Buka semua</a></div>
  @include('dashboard._vp-table', ['rows' => $drafts, 'empty' => 'Belum ada draft.'])
</section>
@endif
<section class="card flush"><div style="padding:16px 20px 0" class="head"><h2>VP terbaru</h2><a href="{{ route('vp.index') }}">Lihat daftar</a></div>
@if($user->role === 'maker')
  @include('dashboard._vp-table', ['rows' => $recent, 'empty' => 'Belum ada VP.'])
@else
<div class="tbl-wrap"><table class="tbl stack"><thead><tr><th>No. registrasi</th><th>Referensi</th><th>Uraian</th><th>Jenis</th><th class="r">Nominal (Rp)</th><th>Status</th></tr></thead><tbody>@forelse($recent as $vp)<tr><td data-l="No. registrasi"><a href="{{ route('vp.show', $vp->id) }}"><b>{{ $vp->reg_no ?: 'Draft #'.$vp->id }}</b></a><div class="small muted">{{ \Carbon\Carbon::parse($vp->created_at)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }}</div></td><td data-l="Referensi">{{ $vp->ref_no ?: '-' }}</td><td data-l="Uraian">{{ $vp->description ?: '-' }}</td><td data-l="Jenis"><span class="pill {{ $vp->kind === 'MASS' ? 'st-wait' : 'st-draft' }}">{{ $vp->kind === 'MASS' ? 'Massal' : 'Non massal' }}</span></td><td data-l="Nominal" class="r"><b>{{ number_format($vp->total,0,',','.') }}</b></td><td data-l="Status"><span class="pill {{ $statusClasses[$vp->status] ?? '' }}">{{ $vp->status }}</span></td></tr>@empty<tr><td colspan="6" class="muted">Belum ada VP.</td></tr>@endforelse</tbody></table></div>
@endif
</section>
@endsection
