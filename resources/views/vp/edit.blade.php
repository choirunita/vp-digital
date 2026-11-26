@extends('layouts.app')

@section('content')
@php($isFresh = $vp->status === 'DRAFT' && blank($vp->description) && blank($vp->ref_no) && $lines->isEmpty() && $attachments->isEmpty())
@php($kind = old('kind', $vp->kind))
@php($isMulti = $vp->kind === 'MULTI')
@php($kindHelp = ['SINGLE' => 'Satu nomor referensi bank untuk satu rekening penerima.', 'MULTI' => 'Beberapa transfer terpisah: setiap rekening penerima punya nomor referensi bank sendiri.', 'MASS' => 'Satu nomor referensi bank (transfer massal) untuk banyak rekening penerima.'])
<div class="head">
    <div class="t">
        <span class="crumb"><a href="{{ route('vp.index') }}">VP saya</a> / {{ $vp->reg_no ?: 'Draft #'.$vp->id }}</span>
        <h1>Buat voucher pembayaran</h1>
    </div>
    <span class="pill st-draft">{{ $vp->status === 'DIKEMBALIKAN' ? 'Dikembalikan · perlu diperbaiki' : 'Draft · nomor terbit saat diajukan' }}</span>
</div>

<section class="card vp-payment-card">
    <div class="head">
        <h2>Data pembayaran</h2>
        <div class="seg" role="group" aria-label="Jenis voucher pembayaran">
            <label><input type="radio" form="payment-form" name="kind" value="SINGLE" @checked($kind === 'SINGLE')> Non massal · 1 penerima</label>
            <label><input type="radio" form="payment-form" name="kind" value="MULTI" @checked($kind === 'MULTI')> Non massal · banyak penerima</label>
            <label><input type="radio" form="payment-form" name="kind" value="MASS" @checked($kind === 'MASS')> Massal · banyak penerima</label>
        </div>
    </div>
    <p class="kind-help" id="kind-help" data-saved="{{ $vp->kind }}" data-help='@json($kindHelp)'><span>{{ $kindHelp[$vp->kind] ?? '' }}</span><b class="kind-pending" hidden>Klik "Simpan data pembayaran" untuk menerapkan jenis baru.</b></p>
    <form id="payment-form" method="post" action="{{ route('vp.update', $vp->id) }}" class="vp-payment-form" data-fresh="{{ $isFresh ? route('vp.destroy', $vp->id) : '' }}" data-dirty="{{ $errors->any() && old('description') !== null ? 1 : 0 }}">
        @csrf
        <input type="hidden" name="next" value="">
        <div class="grid vp-payment-grid">
            <label class="field">Bank pembayar (rekening PCS)<select name="pcs_account_id"><option value="">Pilih rekening PCS</option>@foreach ($pcsAccounts as $p)<option value="{{ $p->id }}" @selected(old('pcs_account_id', $vp->pcs_account_id) == $p->id)>{{ $p->bank }} · {{ $p->account_no }}</option>@endforeach</select></label>
            <label class="field ref-vp" @if($kind === 'MULTI') hidden @endif>Nomor referensi bank<input name="ref_no" value="{{ old('ref_no', $vp->ref_no) }}" placeholder="Nomor referensi bank"></label>
            <div class="field ref-multi" @if($kind !== 'MULTI') hidden @endif>Nomor referensi bank<span class="ref-multi-note">Diisi per penerima di bawah.</span></div>
            <label class="field">Tanggal pembayaran<input type="date" name="pay_date" value="{{ old('pay_date', $vp->pay_date) }}"></label>
        </div>
        <label class="field">Uraian pembayaran<textarea name="description" rows="2" required placeholder="Contoh: Pembayaran jasa sewa alat berat Oktober 2026">{{ old('description', $vp->description) }}</textarea></label>
        <div class="actions"><button class="btn pri">Simpan data pembayaran</button><span class="muted">Ubah jenis lalu simpan untuk berpindah antara non massal dan massal.</span></div>
    </form>
</section>

<section class="card">
    <div class="head"><h2 id="recipient-heading" data-existing-count="{{ $lines->count() }}">Daftar penerima · {{ $lines->count() }} orang</h2><a href="{{ route('vendors.create') }}">+ Daftarkan rekening baru</a></div>
    @if ($lines->isEmpty())
        <p class="muted">Belum ada penerima.</p>
    @else
        <div class="tbl-wrap"><table class="tbl stack"><thead><tr><th>Penerima</th><th>Bank · rekening</th>@if($isMulti)<th>No. referensi bank</th>@endif<th>Keterangan</th><th class="r">Nominal (Rp)</th><th></th></tr></thead><tbody>
        @foreach ($lines as $line)
            <tr><td data-l="Penerima"><b>{{ $line->name }}</b><div class="small muted">{{ $line->account_name }}</div></td><td data-l="Bank · rekening">{{ $line->bank }} · {{ $line->account_no }}</td>@if($isMulti)<td data-l="No. referensi bank"><form method="post" action="{{ route('vp.lines.ref', [$vp->id, $line->id]) }}" class="line-ref {{ trim((string) $line->ref_no) === '' ? 'empty' : '' }}">@csrf<input name="ref_no" value="{{ $line->ref_no }}" placeholder="Wajib diisi" aria-label="No. referensi bank {{ $line->name }}" required><button class="btn sm">Simpan</button></form></td>@endif<td data-l="Keterangan">{{ $line->note ?: '-' }}</td><td data-l="Nominal" class="r"><b>{{ number_format($line->amount, 0, ',', '.') }}</b></td><td data-l=""><form method="post" action="{{ route('vp.lines.destroy', [$vp->id, $line->id]) }}">@csrf<button class="btn danger sm">Hapus</button></form></td></tr>
        @endforeach
        </tbody></table></div>
    @endif

    @if($vp->kind === 'SINGLE' && $lines->isNotEmpty())<p class="small muted" style="margin:0">VP non massal · 1 penerima hanya berisi satu penerima. Memilih penerima baru akan menggantikan penerima di atas.</p>@endif
    <form id="recipient-form" method="post" action="{{ route('vp.lines.store', $vp->id) }}" class="vp-recipient-form {{ $isMulti ? 'has-ref' : '' }}" data-single="{{ $vp->kind === 'SINGLE' ? 1 : 0 }}">
        @csrf
        <label class="field vp-vendor-search">Pilih penerima dari rekening terdaftar<input type="search" id="vendor-search" autocomplete="off" placeholder="Cari nama, bank, atau nomor rekening..."><div id="vendor-results" hidden style="margin-top:8px;max-height:220px;overflow:auto;border:1px solid var(--line);border-radius:8px;background:#fff"></div><select name="vendor_id" id="vendor-select" required><option value="">Pilih rekening aktif</option>@foreach ($vendors as $v)<option value="{{ $v->id }}" data-search="{{ strtolower($v->name.' '.$v->bank.' '.$v->account_no.' '.$v->account_name) }}">{{ $v->name }} · {{ $v->bank }} · {{ $v->account_no }}</option>@endforeach</select></label>
        @if($isMulti)<label class="field">No. referensi bank<input name="ref_no" value="{{ old('ref_no') }}" placeholder="Referensi transfer penerima ini" required></label>@endif
        <label class="field">Nominal (Rp)<input id="recipient-amount" name="amount" type="text" inputmode="numeric" placeholder="Contoh: 79.000.000" required></label>
        <label class="field">Keterangan baris (opsional)<input name="note" placeholder="Keterangan pembayaran"></label>
        @if($vp->kind !== 'SINGLE')<div class="field"><span>&nbsp;</span><button class="btn pri">Simpan / Tambah Penerima</button></div>@endif
        @if($vp->kind === 'SINGLE')<p class="small muted" style="margin:0">Pilih rekening dan isi nominal, lalu lampirkan dokumen pendukung untuk menyimpan penerima.</p>@endif
    </form>
    @if($vp->kind !== 'SINGLE')
    <form method="post" action="{{ route('vp.lines.import', $vp->id) }}" enctype="multipart/form-data" class="import-box">
        @csrf
        <div><b>Unggah daftar penerima dari CSV</b><p class="small muted">Kolom wajib: <code>nama, bank, no_rekening, nominal{{ $isMulti ? ', no_referensi' : '' }}</code>. Opsional: <code>keterangan</code>. Rekening wajib sudah aktif pada master rekening penerima. Pemisah koma atau titik koma (CSV dari Excel) sama-sama bisa.</p></div>
        <div class="actions"><input type="file" name="csv" accept=".csv,text/csv" required><select name="mode"><option value="replace">Ganti semua baris</option><option value="append">Tambahkan ke baris saat ini</option></select>@if($isMulti || $vp->kind === 'MASS')<a class="btn" href="{{ asset($isMulti ? 'contoh/contoh-penerima-banyak-referensi.csv' : 'contoh/contoh-penerima.csv') }}" download>Download Template CSV</a>@endif<button class="btn pri">Unggah CSV</button></div>
    </form>
    @endif
</section>

<section class="card">
    <h2>Dokumen pendukung</h2>
    <form id="supporting-documents-form" method="post" action="{{ route('vp.attachments.store', $vp->id) }}" enctype="multipart/form-data" class="actions" data-has-attachments="{{ $attachments->isNotEmpty() ? 1 : 0 }}">
        @csrf
        <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" required>
        <button class="btn">Lampirkan</button><span class="small muted">Bukti transaksi bank, invoice, atau BAST. Maks. 10 MB per berkas.</span>
    </form>
    @if ($attachments->isNotEmpty())
        <ul class="attachment-list">@foreach ($attachments as $attachment)<li><a href="{{ route('vp.attachments.download', [$vp->id, $attachment->id]) }}">{{ $attachment->filename }}</a><span class="small muted">{{ number_format($attachment->size / 1024, 0) }} KB</span><form method="post" action="{{ route('vp.attachments.destroy', [$vp->id, $attachment->id]) }}" onsubmit="return confirm('Hapus dokumen {{ addslashes($attachment->filename) }}?');">@csrf<button class="btn danger sm" type="submit">Hapus</button></form></li>@endforeach</ul>
    @endif
</section>

<section class="note submit-guide"><b>Sebelum diajukan:</b><ul><li>{{ $isMulti ? 'Isi nomor referensi bank untuk setiap penerima.' : 'Isi nomor referensi bank.' }}</li>@if($vp->kind === 'SINGLE')<li>Pilih tepat satu penerima.</li>@endif<li>Isi uraian pembayaran.</li><li>Tambahkan minimal satu penerima.</li><li>Lampirkan minimal satu dokumen pendukung.</li></ul></section>

<section class="bar">
    <div><span class="small muted">Total pembayaran · {{ $lines->count() }} penerima</span><div class="tot">Rp {{ number_format($vp->total, 0, ',', '.') }}</div><em class="small muted">{{ ucfirst(\App\Support\Fmt::terbilang($vp->total)) }}</em></div>
    <div class="actions">
        <a class="btn" href="{{ route('vp.pdf', $vp->id) }}" target="_blank" rel="noopener">Pratinjau PDF</a>
        <form method="post" action="{{ route('vp.destroy', $vp->id) }}" data-no-guard onsubmit="return confirm('Hapus draft VP ini? Tindakan ini tidak dapat dibatalkan.');">@csrf<button class="btn" type="submit">Hapus draft</button></form>
        <button class="btn" type="submit" form="payment-form">Simpan draf</button>
        <form method="post" action="{{ route('vp.submit', $vp->id) }}">@csrf<button class="btn gold" type="submit">Ajukan ke Checker</button></form>
    </div>
</section>

<dialog class="leave-dialog" id="leave-dialog">
    <h3>Simpan sebagai draf?</h3>
    <p class="muted" data-msg-fresh="Draf ini belum pernah disimpan. Jika tidak disimpan, draf akan dibuang." data-msg-changed="Data pembayaran yang Anda ubah belum disimpan.">Data pembayaran yang Anda ubah belum disimpan.</p>
    <div class="actions"><button type="button" class="btn" data-leave="cancel">Batal</button><button type="button" class="btn danger" data-leave="discard">Jangan simpan</button><button type="button" class="btn pri" data-leave="save">Simpan draf</button></div>
</dialog>
<script src="{{ asset('js/vp-draft-guard.js') }}?v={{ @filemtime(public_path('js/vp-draft-guard.js')) }}" defer></script>

<script>
(function () {
    const help = document.getElementById('kind-help'); if (!help) return;
    const texts = JSON.parse(help.dataset.help), saved = help.dataset.saved;
    const vpRef = document.querySelector('.ref-vp'), multiRef = document.querySelector('.ref-multi');
    function sync() {
        const picked = document.querySelector('input[name=kind]:checked'); if (!picked) return;
        help.querySelector('span').textContent = texts[picked.value] || '';
        help.querySelector('.kind-pending').hidden = picked.value === saved;
        vpRef.hidden = picked.value === 'MULTI'; multiRef.hidden = picked.value !== 'MULTI';
    }
    document.querySelectorAll('input[name=kind]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
})();
(function () {
    const vendorSearch = document.getElementById('vendor-search');
    const vendorSelect = document.getElementById('vendor-select');
    const vendorResults = document.getElementById('vendor-results');
    if (!vendorSearch || !vendorSelect || !vendorResults) return;

    const vendorOptions = Array.from(vendorSelect.options).slice(1).map(function (option) {
        return { value: option.value, label: option.textContent.trim(), search: option.dataset.search || '' };
    });

    vendorSearch.addEventListener('input', function () {
        const keyword = this.value.toLocaleLowerCase().trim();
        vendorResults.replaceChildren();
        if (!keyword) { vendorResults.hidden = true; return; }
        const matches = vendorOptions.filter(function (option) { return option.search.includes(keyword); });
        if (!matches.length) {
            vendorResults.textContent = 'Rekening tidak ditemukan.';
            vendorResults.style.padding = '10px 12px';
            vendorResults.hidden = false;
            return;
        }
        vendorResults.style.padding = '0';
        matches.forEach(function (option) {
            const result = document.createElement('button');
            result.type = 'button';
            result.textContent = option.label;
            result.style.cssText = 'display:block;width:100%;padding:10px 12px;border:0;border-bottom:1px solid var(--line);background:#fff;text-align:left;cursor:pointer';
            result.addEventListener('click', function () {
                vendorSelect.value = option.value;
                vendorSearch.value = option.label;
                vendorResults.hidden = true;
                vendorSelect.dispatchEvent(new Event('change'));
            });
            vendorResults.append(result);
        });
        vendorResults.hidden = false;
    });
})();
(function () {
    const form = document.getElementById('recipient-form');
    const vendor = document.getElementById('vendor-select');
    const amount = document.getElementById('recipient-amount');
    if (!form || !vendor || !amount) return;

    function numericAmount() { return Number(amount.value.replace(/\D/g, '')); }
    function formatAmount() {
        const digits = amount.value.replace(/\D/g, '');
        amount.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    // Untuk VP massal/banyak penerima, nominal tetap diberi pemisah ribuan saat diketik.
    if (form.dataset.single !== '1') {
        amount.addEventListener('input', formatAmount);
        amount.addEventListener('blur', formatAmount);
        return;
    }

    const note = form.querySelector('input[name=note]');
    const attachmentsForm = document.getElementById('supporting-documents-form');
    const heading = document.getElementById('recipient-heading');
    const storageKey = 'vp-single-recipient-{{ $vp->id }}';
    const attachmentFlagKey = storageKey + '-attachment-uploaded';

    function saveForAttachment() {
        if (!vendor.value || numericAmount() <= 0) return;
        localStorage.setItem(storageKey, JSON.stringify({
            vendorId: vendor.value,
            vendorLabel: vendor.options[vendor.selectedIndex]?.text || '',
            amount: amount.value,
            note: note?.value || '',
        }));
    }

    vendor.addEventListener('change', function () {
        if (heading) {
            const count = vendor.value ? 1 : Number(heading.dataset.existingCount || 0);
            heading.textContent = 'Daftar penerima · ' + count + ' orang';
        }
        if (!amount.value) amount.focus();
        saveForAttachment();
    });
    amount.addEventListener('input', formatAmount);
    amount.addEventListener('change', saveForAttachment);
    note?.addEventListener('change', saveForAttachment);

    attachmentsForm?.addEventListener('submit', function () {
        saveForAttachment();
        if (localStorage.getItem(storageKey)) sessionStorage.setItem(attachmentFlagKey, '1');
    });

    if (attachmentsForm?.dataset.hasAttachments === '1' && sessionStorage.getItem(attachmentFlagKey)) {
        sessionStorage.removeItem(attachmentFlagKey);
        try {
            const saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
            if (saved?.vendorId && Number(String(saved.amount).replace(/\D/g, '')) > 0) {
                vendor.value = saved.vendorId;
                amount.value = saved.amount;
                if (note) note.value = saved.note || '';
                localStorage.removeItem(storageKey);
                form.requestSubmit();
            }
        } catch (_) { localStorage.removeItem(storageKey); }
    }
})();
</script>
@endsection
