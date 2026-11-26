@extends('layouts.app', ['title' => 'Jejak audit'])
@php use App\Support\Fmt; @endphp
@section('content')
<div class="head"><div class="t"><span class="crumb">Jejak audit</span><h1>Jejak audit aplikasi</h1></div>
  <form method="get" class="actions"><label class="sr" for="q">Cari</label><input id="q" name="q" type="search" value="{{ $q }}" placeholder="Cari pengguna, aktivitas, atau nomor VP" style="width:300px"><button class="btn" type="submit">Cari</button></form>
</div>
<p class="muted" style="margin:0">Waktu dicatat server (WIB). Catatan ini hanya bisa ditambah; database menolak perubahan dan penghapusan, termasuk oleh Admin. Menampilkan 500 catatan terbaru.</p>
<section class="card flush">
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Objek</th><th>Keterangan</th><th>IP</th></tr></thead>
    <tbody>@foreach ($rows as $a)
      <tr><td class="num" style="white-space:nowrap">{{ Fmt::wib($a->at) }}</td><td>{{ $a->username ?: '-' }}</td><td><b>{{ $a->action }}</b></td>
        <td>@if ($a->entity === 'vp' && $a->entity_id)<a href="{{ url('/vp/'.$a->entity_id) }}">VP #{{ $a->entity_id }}</a>@elseif ($a->entity === 'vendor' && $a->entity_id)<a href="{{ url('/rekening/'.$a->entity_id) }}">Rekening #{{ $a->entity_id }}</a>@else{{ $a->entity }}@endif</td>
        <td class="small" style="max-width:360px;overflow-wrap:anywhere">{{ $a->detail }}</td><td class="small muted">{{ $a->ip }}</td></tr>
    @endforeach</tbody>
  </table></div>
</section>
@endsection
