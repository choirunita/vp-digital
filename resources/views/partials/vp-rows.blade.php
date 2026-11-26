@php use App\Support\Fmt; @endphp
<div class="tbl-wrap">
<table class="tbl stack">
  <thead><tr><th>No. registrasi</th><th>Bank · referensi</th><th>Penerima / uraian</th><th>Jenis</th><th class="r">Nominal (Rp)</th><th>Status</th></tr></thead>
  <tbody>
  @forelse ($rows as $v)
    <tr>
      <td data-l="No. registrasi"><a href="{{ url('/vp/'.$v->id) }}"><b class="num">{{ $v->label() }}</b></a><div class="small muted">{{ Fmt::wib($v->submitted_at ?? $v->created_at) }}</div></td>
      <td data-l="Bank · referensi"><b>{{ $v->pcs_bank }}</b><div class="small muted num">{{ $v->ref_no }}</div></td>
      <td data-l="Penerima">{{ $v->kind === 'MASS' ? $v->n_lines.' penerima' : ($v->first_name ?: '-') }}<div class="small muted">{{ $v->description }}</div></td>
      <td data-l="Jenis"><span class="pill {{ $v->kind === 'MASS' ? 'st-wait' : 'st-draft' }}">{{ $v->kind === 'MASS' ? 'Massal' : 'Non massal' }}</span></td>
      <td data-l="Nominal (Rp)" class="r num"><b>{{ Fmt::angka($v->total) }}</b></td>
      <td data-l="Status"><span class="pill {{ Fmt::status($v->status)['cls'] }}">{{ Fmt::status($v->status)['label'] }}</span></td>
    </tr>
  @empty
    <tr><td colspan="6" class="muted">Belum ada VP.</td></tr>
  @endforelse
  </tbody>
</table>
</div>
