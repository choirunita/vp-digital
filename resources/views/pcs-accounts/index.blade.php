@extends('layouts.app')

@section('content')
<div class="head"><div class="t"><span class="crumb">{{ auth()->user()->role === 'admin' ? 'Administrasi' : 'VP Digital' }}</span><h1>Rekening Pengirim</h1></div></div>

<form method="post" action="{{ $editAccount ? route('pcs.update', $editAccount->id) : route('pcs.store') }}" class="card">@csrf<h2>{{ $editAccount ? 'Ubah rekening pengirim' : 'Tambah rekening pengirim' }}</h2><div class="grid"><label class="field" for="bank">Bank<input id="bank" name="bank" type="text" required maxlength="100" value="{{ old('bank', $editAccount->bank ?? '') }}"></label><label class="field" for="account_no">No. rekening<input id="account_no" name="account_no" type="text" inputmode="numeric" required value="{{ old('account_no', $editAccount->account_no ?? '') }}"></label><label class="field" for="account_name">Nama rekening<input id="account_name" name="account_name" type="text" required value="{{ old('account_name', $editAccount->account_name ?? 'PT Petrokopindo Cipta Selaras') }}"></label></div><div class="actions"><button class="btn pri" type="submit">{{ $editAccount ? (auth()->user()->role === 'maker' ? 'Ajukan perubahan ke Checker' : 'Simpan perubahan') : (auth()->user()->role === 'maker' ? 'Ajukan ke Checker' : 'Tambah') }}</button>@if($editAccount)<a class="btn" href="{{ route('pcs.index') }}">Batal</a>@endif</div>@if(auth()->user()->role === 'maker')<p class="small muted" style="margin:0">{{ $editAccount ? 'Perubahan rekening akan diterapkan setelah disetujui Checker.' : 'Rekening baru akan dapat digunakan setelah disetujui Checker.' }}</p>@endif</form>

@if(auth()->user()->role === 'checker')
  <section class="card"><h2>Menunggu persetujuan · {{ $pending->count() }}</h2>@forelse($pending as $account)<form method="post" action="{{ route('pcs.review', $account->id) }}" class="note">@csrf<b>{{ $account->bank }} · {{ $account->account_no }}</b><div class="small muted">a.n. {{ $account->account_name }}</div><div class="actions"><button class="btn pri sm" name="action" value="setujui">Setujui</button><button class="btn danger sm" name="action" value="tolak">Tolak</button></div></form>@empty<p class="muted">Tidak ada pengajuan rekening pengirim.</p>@endforelse</section>
  <section class="card"><h2>Menunggu persetujuan perubahan · {{ $pendingChanges->count() }}</h2>@forelse($pendingChanges as $change)<form method="post" action="{{ route('pcs.changes.review', $change->id) }}" class="note">@csrf<div><b>Data saat ini:</b> {{ $change->current_bank }} · {{ $change->current_account_no }} · a.n. {{ $change->current_account_name }}</div><div class="small muted"><b>Perubahan diajukan:</b> {{ $change->bank }} · {{ $change->account_no }} · a.n. {{ $change->account_name }}</div><div class="actions"><button class="btn pri sm" name="action" value="setujui">Setujui perubahan</button><button class="btn danger sm" name="action" value="tolak">Tolak</button></div></form>@empty<p class="muted">Tidak ada pengajuan perubahan rekening.</p>@endforelse</section>
@endif

<section class="card flush"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Bank</th><th>No. rekening</th><th>Nama rekening</th><th>Status</th><th>Pengaju</th><th>Aksi</th></tr></thead><tbody>
@forelse($rows as $a)
  <tr><td><b>{{ $a->bank }}</b></td><td class="num">{{ $a->account_no }}</td><td>{{ $a->account_name }}</td><td>
    @if(auth()->user()->role === 'admin')
      <form method="post" action="{{ route('pcs.toggle', $a->id) }}" class="actions">@csrf
    @endif
    <span class="pill {{ $a->status === 'ACTIVE' ? 'st-ok' : 'st-draft' }}">{{ ['PENDING' => 'Menunggu Checker', 'ACTIVE' => 'Aktif', 'REJECTED' => 'Ditolak', 'INACTIVE' => 'Nonaktif'][$a->status] ?? $a->status }}</span>
    @if(auth()->user()->role === 'admin')
      <button class="btn sm" type="submit">{{ $a->active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
    @endif
  </td><td>{{ $a->created_name ?: '-' }}</td><td><a class="btn sm" href="{{ route('pcs.index', ['edit' => $a->id]) }}">Ubah</a></td></tr>
@empty
  <tr><td colspan="6" class="muted">Belum ada rekening PCS.</td></tr>
@endforelse
</tbody></table></div></section>
@endsection
