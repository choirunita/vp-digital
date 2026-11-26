<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VpController extends Controller
{
    private function vpForMaker(Request $request, int $id): object
    {
        $vp = DB::table('vp')->where('id', $id)->where('maker_id', $request->user()->id)->first();
        abort_unless($vp, 404, 'VP tidak ditemukan.'); return $vp;
    }
    private function audit(Request $request, string $action, int $id, string $detail = ''): void
    {
        DB::table('audit_log')->insert(['at' => now(), 'user_id' => $request->user()->id, 'username' => $request->user()->username, 'action' => $action, 'entity' => 'vp', 'entity_id' => $id, 'detail' => $detail, 'ip' => $request->ip()]);
    }
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $month = (string) $request->query('bulan', '');
        $search = trim((string) $request->query('q', ''));
        if ($request->user()->role === 'maker') $this->purgeUntouchedDrafts($request->user()->id);
        $rows = DB::table('vp as v')->leftJoin('pcs_accounts as p', 'p.id', '=', 'v.pcs_account_id')->select('v.*', 'p.bank as pcs_bank')
            ->selectSub(DB::table('vp_lines')->selectRaw('COUNT(*)')->whereColumn('vp_lines.vp_id', 'v.id'), 'n_lines')
            ->selectSub(DB::table('vp_lines')->select('name')->whereColumn('vp_lines.vp_id', 'v.id')->orderBy('id')->limit(1), 'first_name')
            ->when($request->user()->role === 'maker', fn ($q) => $q->where('v.maker_id', $request->user()->id))
            ->when($status !== '', fn ($q) => $q->where('v.status', $status))
            ->when(preg_match('/^\d{4}-\d{2}$/', $month) === 1, fn ($q) => $q->whereRaw("DATE_FORMAT(COALESCE(v.pay_date, v.created_at), '%Y-%m') = ?", [$month]))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) { $like = '%'.$search.'%'; $sub->where('v.reg_no', 'like', $like)->orWhere('v.ref_no', 'like', $like)->orWhere('v.description', 'like', $like)->orWhereExists(fn ($lines) => $lines->selectRaw('1')->from('vp_lines as l')->whereColumn('l.vp_id', 'v.id')->where('l.name', 'like', $like)); }))
            ->orderByDesc('v.id')->get();
        return view('vp.index', compact('rows', 'status', 'month', 'search'));
    }

    public function show(Request $request, int $id): View
    {
        $vp = DB::table('vp as v')->leftJoin('pcs_accounts as p', 'p.id', '=', 'v.pcs_account_id')->join('users as maker', 'maker.id', '=', 'v.maker_id')->leftJoin('users as checker', 'checker.id', '=', 'v.checker_id')->leftJoin('users as approver', 'approver.id', '=', 'v.approver1_id')->leftJoin('users as printer', 'printer.id', '=', 'v.printed_by')->select('v.*', 'p.bank as pcs_bank', 'p.account_no as pcs_account_no', 'maker.full_name as maker_name', 'checker.full_name as checker_name', 'approver.full_name as approver_name', 'printer.full_name as printed_name')->where('v.id', $id)->first();
        abort_unless($vp, 404, 'VP tidak ditemukan.');
        abort_if($request->user()->role === 'maker' && $vp->maker_id !== $request->user()->id, 403, 'Anda hanya dapat melihat VP yang Anda buat.');
        $lines = DB::table('vp_lines')->where('vp_id', $id)->orderBy('id')->get();
        $history = DB::table('vp_history as h')->join('users as u', 'u.id', '=', 'h.user_id')->select('h.*', 'u.full_name', 'u.role')->where('h.vp_id', $id)->orderByDesc('h.id')->get();
        return view('vp.show', compact('vp', 'lines', 'history'));
    }
    public function create(Request $request): RedirectResponse
    {
        $data = $request->validate(['kind' => ['required','in:SINGLE,MULTI,MASS']]);
        $this->purgeUntouchedDrafts($request->user()->id);
        $id = DB::table('vp')->insertGetId(['status' => 'DRAFT', 'kind' => $data['kind'], 'pcs_account_id' => DB::table('pcs_accounts')->where('active', true)->value('id'), 'pay_date' => today(), 'maker_id' => $request->user()->id, 'created_at' => now()]);
        DB::table('vp_history')->insert(['vp_id' => $id, 'user_id' => $request->user()->id, 'action' => 'Draft dibuat', 'to_status' => 'DRAFT', 'note' => '', 'at' => now()]);
        $this->audit($request, 'VP_DRAFT', $id, $data['kind']); return redirect()->route('vp.edit', $id);
    }
    // Draf yang dibuka lalu ditinggalkan tanpa pernah disimpan: belum ada uraian, referensi, penerima, maupun lampiran.
    private function purgeUntouchedDrafts(int $makerId, int $olderThanMinutes = 5): void
    {
        $ids = DB::table('vp as v')->where('v.maker_id', $makerId)->where('v.status', 'DRAFT')->whereNull('v.reg_no')
            ->where(fn ($q) => $q->whereNull('v.description')->orWhere('v.description', ''))
            ->where(fn ($q) => $q->whereNull('v.ref_no')->orWhere('v.ref_no', ''))
            ->where('v.created_at', '<', now()->subMinutes($olderThanMinutes))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('vp_lines')->whereColumn('vp_lines.vp_id', 'v.id'))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('vp_attachments')->whereColumn('vp_attachments.vp_id', 'v.id'))
            ->pluck('v.id');
        if ($ids->isEmpty()) return;
        DB::transaction(function () use ($ids) {
            DB::table('vp_history')->whereIn('vp_id', $ids)->delete();
            DB::table('audit_log')->where('entity', 'vp')->whereIn('entity_id', $ids)->delete();
            DB::table('vp')->whereIn('id', $ids)->delete();
        });
    }
    private function paymentData(Request $request): array
    {
        $data = $request->validate(['kind' => ['required','in:SINGLE,MULTI,MASS'], 'pcs_account_id' => ['nullable','integer','exists:pcs_accounts,id'], 'ref_no' => ['nullable','string','max:255'], 'pay_date' => ['nullable','date'], 'description' => ['required','string','max:5000']]);
        $data['ref_no'] = trim((string) ($data['ref_no'] ?? '')); // kolom NOT NULL: kosong disimpan sebagai ''
        return $data;
    }
    private function afterSave(Request $request, RedirectResponse $default, string $message): RedirectResponse
    {
        $next = (string) $request->input('next', ''); // hanya path internal, cegah open redirect
        $target = (str_starts_with($next, '/') && !str_starts_with($next, '//') && !str_contains($next, '\\')) ? redirect($next) : $default;
        return $target->with('ok', $message);
    }
    public function edit(Request $request, int $id): View
    {
        $vp = $this->vpForMaker($request, $id); abort_if(!in_array($vp->status, ['DRAFT','DIKEMBALIKAN']), 403, 'VP sudah tidak dapat diubah.');
        return view('vp.edit', ['vp' => $vp, 'lines' => DB::table('vp_lines')->where('vp_id', $id)->orderBy('id')->get(), 'attachments' => DB::table('vp_attachments')->where('vp_id', $id)->orderByDesc('id')->get(), 'vendors' => DB::table('vendors')->where('status','ACTIVE')->orderBy('name')->get(), 'pcsAccounts' => DB::table('pcs_accounts')->where('active', true)->orderBy('bank')->get()]);
    }
    public function update(Request $request, int $id): RedirectResponse
    {
        $vp = $this->vpForMaker($request, $id); abort_if(!in_array($vp->status, ['DRAFT','DIKEMBALIKAN']), 403);
        $data = $this->paymentData($request);
        if ($data['kind'] === 'SINGLE' && DB::table('vp_lines')->where('vp_id', $id)->count() > 1) return back()->withInput()->withErrors(['kind' => 'VP ini berisi lebih dari satu penerima. Hapus penerima hingga tersisa satu sebelum mengubah jenis ke non massal · 1 penerima.']);
        DB::table('vp')->where('id', $id)->update($data);
        return $this->afterSave($request, back(), 'Data VP disimpan.');
    }
    public function addLine(Request $request, int $id): RedirectResponse
    {
        $vp = $this->vpForMaker($request, $id); abort_if(!in_array($vp->status, ['DRAFT','DIKEMBALIKAN']), 403);
        $request->merge(['amount' => preg_replace('/\D/', '', (string) $request->input('amount'))]);
        $data = $request->validate(['vendor_id' => ['required','integer'], 'amount' => ['required','numeric','min:1'], 'note' => ['nullable','string','max:1000'], 'ref_no' => [$vp->kind === 'MULTI' ? 'required' : 'nullable','string','max:100']], ['ref_no.required' => 'Isi nomor referensi bank untuk penerima ini.']);
        $vendor = DB::table('vendors')->where('id', $data['vendor_id'])->where('status', 'ACTIVE')->first();
        if (!$vendor) return back()->withErrors(['vendor_id' => 'Pilih rekening penerima aktif.']);
        if ($vp->kind === 'SINGLE') DB::table('vp_lines')->where('vp_id', $id)->delete();
        DB::table('vp_lines')->insert(['vp_id' => $id, 'vendor_id' => $vendor->id, 'name' => $vendor->name, 'bank' => $vendor->bank, 'account_no' => $vendor->account_no, 'account_name' => $vendor->account_name, 'ref_no' => $vp->kind === 'MULTI' ? trim((string) ($data['ref_no'] ?? '')) : '', 'amount' => $data['amount'], 'note' => $data['note'] ?? '']);
        DB::table('vp')->where('id', $id)->update(['total' => DB::table('vp_lines')->where('vp_id', $id)->sum('amount')]);
        return back()->with('ok', 'Penerima ditambahkan.');
    }
    public function updateLineRef(Request $request, int $id, int $lineId): RedirectResponse
    {
        $vp = $this->vpForMaker($request, $id); abort_if(!in_array($vp->status, ['DRAFT','DIKEMBALIKAN']), 403);
        $data = $request->validate(['ref_no' => ['required','string','max:100']], ['ref_no.required' => 'Isi nomor referensi bank.']);
        DB::table('vp_lines')->where('id', $lineId)->where('vp_id', $id)->update(['ref_no' => trim($data['ref_no'])]);
        return back()->with('ok', 'Nomor referensi penerima disimpan.');
    }
    private function csvHeader(string $value): string
    {
        $key = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $value)))), '_');
        $aliases = ['nama_penerima' => 'nama', 'penerima' => 'nama', 'nama_bank' => 'bank', 'no_rek' => 'no_rekening', 'nomor_rekening' => 'no_rekening', 'norek' => 'no_rekening', 'rekening' => 'no_rekening', 'nominal_rp' => 'nominal', 'jumlah' => 'nominal', 'no_ref' => 'no_referensi', 'nomor_referensi' => 'no_referensi', 'referensi' => 'no_referensi', 'no_referensi_bank' => 'no_referensi', 'ket' => 'keterangan'];
        return $aliases[$key] ?? $key;
    }
    private function csvAmount(string $value): int
    {
        $value = preg_replace('/[^0-9.,]/', '', $value);
        $value = preg_replace('/[.,]\d{1,2}$/', '', $value); // buang sen: 1.500.000,00 atau 1500000.00
        return (int) preg_replace('/\D/', '', $value);
    }
    public function removeAttachment(Request $request, int $id, int $attachment): RedirectResponse
    {
        $vp = $this->vpForMaker($request, $id); abort_if(!in_array($vp->status, ['DRAFT','DIKEMBALIKAN']), 403, 'VP sudah tidak dapat diubah.');
        $file = DB::table('vp_attachments')->where('id', $attachment)->where('vp_id', $id)->first(); abort_unless($file, 404);
        DB::table('vp_attachments')->where('id', $file->id)->delete();
        try { Storage::disk('local')->delete($file->stored_name); } catch (\Throwable) {}
        $this->audit($request, 'VP_LAMPIRAN_HAPUS', $id, $file->filename);
        return back()->with('ok', 'Dokumen "'.$file->filename.'" dihapus.');
    }
    public function removeLine(Request $request, int $id, int $lineId): RedirectResponse
    {
        $this->vpForMaker($request, $id); DB::table('vp_lines')->where('id', $lineId)->where('vp_id', $id)->delete(); DB::table('vp')->where('id', $id)->update(['total' => DB::table('vp_lines')->where('vp_id', $id)->sum('amount')]); return back()->with('ok', 'Penerima dihapus.');
    }
    public function importLines(Request $request, int $id): RedirectResponse
    {
        $vp = $this->vpForMaker($request, $id); abort_if(!in_array($vp->status, ['DRAFT','DIKEMBALIKAN']), 403);
        $data = $request->validate(['csv' => ['required','file','mimes:csv,txt','max:2048'], 'mode' => ['required','in:replace,append']]);
        $handle = fopen($data['csv']->getRealPath(), 'r');
        $first = (string) fgets($handle); rewind($handle);
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        // Excel berbahasa Indonesia menyimpan CSV dengan pemisah titik koma; dukung juga koma dan tab.
        $counts = [';' => substr_count($first, ';'), ',' => substr_count($first, ','), "\t" => substr_count($first, "\t")];
        arsort($counts); $sep = array_key_first($counts);
        $headers = array_map(fn ($value) => $this->csvHeader((string) $value), fgetcsv($handle, null, $sep) ?: []);
        $required = ['nama', 'bank', 'no_rekening', 'nominal'];
        if ($missing = array_diff($required, $headers)) return back()->withErrors(['csv' => 'Header CSV wajib: nama, bank, no_rekening, nominal. Kolom yang belum ditemukan: '.implode(', ', $missing).'.']);
        $rows = []; $invalid = [];
        while (($values = fgetcsv($handle, null, $sep)) !== false) {
            if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) continue;
            $row = array_combine($headers, array_slice(array_pad($values, count($headers), ''), 0, count($headers)));
            $amount = $this->csvAmount((string) ($row['nominal'] ?? ''));
            $account = preg_replace('/[^0-9A-Za-z]/', '', (string) $row['no_rekening']);
            $vendor = DB::table('vendors')->where('status', 'ACTIVE')->where('bank', trim((string) $row['bank']))
                ->where(fn ($q) => $q->where('account_no', $account)->orWhereRaw("TRIM(LEADING '0' FROM account_no) = ?", [ltrim($account, '0')])) // Excel sering membuang angka 0 di depan
                ->first();
            if (!$vendor || $amount < 1 || ($vp->kind === 'MULTI' && trim((string) ($row['no_referensi'] ?? '')) === '')) { $invalid[] = trim((string) ($row['nama'] ?? '')) ?: 'baris '.(count($rows) + count($invalid) + 2); continue; }
            $rows[] = compact('vendor', 'amount', 'row');
        }
        fclose($handle);
        if (!$rows || $invalid) return back()->withErrors(['csv' => 'CSV ditolak. Pastikan setiap rekening sudah aktif dan nominal valid'.($vp->kind === 'MULTI' ? ', serta kolom no_referensi terisi' : '').'. Baris bermasalah: '.implode(', ', array_slice($invalid, 0, 5)).'.']);
        if ($vp->kind === 'SINGLE' && count($rows) > 1) return back()->withErrors(['csv' => 'VP non massal satu penerima hanya dapat memiliki satu penerima.']);
        DB::transaction(function () use ($data, $id, $rows, $vp) {
            if ($data['mode'] === 'replace') DB::table('vp_lines')->where('vp_id', $id)->delete();
            foreach ($rows as $entry) {
                $vendor = $entry['vendor']; $row = $entry['row'];
                DB::table('vp_lines')->insert(['vp_id' => $id, 'vendor_id' => $vendor->id, 'name' => $vendor->name, 'bank' => $vendor->bank, 'account_no' => $vendor->account_no, 'account_name' => $vendor->account_name, 'ref_no' => $vp->kind === 'MULTI' ? trim((string) ($row['no_referensi'] ?? '')) : '', 'amount' => $entry['amount'], 'note' => trim((string) ($row['keterangan'] ?? ''))]);
            }
            DB::table('vp')->where('id', $id)->update(['total' => DB::table('vp_lines')->where('vp_id', $id)->sum('amount')]);
        });
        return back()->with('ok', count($rows).' penerima berhasil diimpor dari CSV.');
    }
    public function uploadAttachments(Request $request, int $id): RedirectResponse
    {
        $this->vpForMaker($request, $id);
        $data = $request->validate(['attachments' => ['required','array','min:1'], 'attachments.*' => ['file','max:10240','mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx']]);
        foreach ($data['attachments'] as $file) {
            $storedName = $file->storeAs('vp-attachments/'.$id, Str::uuid().'.'.$file->extension(), 'local');
            DB::table('vp_attachments')->insert(['vp_id' => $id, 'filename' => $file->getClientOriginalName(), 'stored_name' => $storedName, 'size' => $file->getSize(), 'sha256' => hash_file('sha256', $file->getRealPath()), 'uploaded_by' => $request->user()->id, 'uploaded_at' => now()]);
        }
        return back()->with('ok', 'Dokumen pendukung berhasil dilampirkan.');
    }
    public function downloadAttachment(Request $request, int $id, int $attachment)
    {
        $vp = DB::table('vp')->where('id', $id)->first(); abort_unless($vp, 404);
        abort_if($request->user()->role === 'maker' && $vp->maker_id !== $request->user()->id, 403);
        $file = DB::table('vp_attachments')->where('id', $attachment)->where('vp_id', $id)->first(); abort_unless($file && Storage::disk('local')->exists($file->stored_name), 404);
        return Storage::disk('local')->download($file->stored_name, $file->filename);
    }
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $vp = $this->vpForMaker($request, $id);
        abort_if(!in_array($vp->status, ['DRAFT','DIKEMBALIKAN']), 403);
        DB::transaction(function () use ($id) {
            DB::table('vp_history')->where('vp_id', $id)->delete();
            DB::table('vp_lines')->where('vp_id', $id)->delete();
            DB::table('audit_log')->where('entity', 'vp')->where('entity_id', $id)->delete();
            DB::table('vp')->where('id', $id)->delete();
        });
        if ($request->boolean('silent')) return redirect()->route('vp.index'); // dibuang otomatis saat meninggalkan draf yang belum pernah disimpan
        return redirect()->route('vp.index')->with('ok', 'Draft VP berhasil dihapus.');
    }
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = collect((array) $request->input('ids', []))->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty()) return back()->withErrors(['ids' => 'Pilih minimal satu draf yang akan dihapus.']);
        $drafts = DB::table('vp')->whereIn('id', $ids)->where('maker_id', $request->user()->id)->where('status', 'DRAFT')->pluck('id');
        if ($drafts->isEmpty()) return back()->withErrors(['ids' => 'Tidak ada draf yang bisa dihapus. Hanya draf milik Anda yang belum diajukan yang dapat dihapus.']);
        $files = DB::table('vp_attachments')->whereIn('vp_id', $drafts)->pluck('stored_name');
        DB::transaction(function () use ($drafts) {
            DB::table('vp_history')->whereIn('vp_id', $drafts)->delete();
            DB::table('vp_attachments')->whereIn('vp_id', $drafts)->delete();
            DB::table('vp_lines')->whereIn('vp_id', $drafts)->delete();
            DB::table('audit_log')->where('entity', 'vp')->whereIn('entity_id', $drafts)->delete();
            DB::table('vp')->whereIn('id', $drafts)->delete();
        });
        foreach ($files as $file) { try { Storage::disk('local')->delete($file); } catch (\Throwable) {} }
        $skipped = $ids->count() - $drafts->count();
        return back()->with('ok', $drafts->count().' draf VP dihapus.'.($skipped ? ' '.$skipped.' dilewati karena bukan draf Anda.' : ''));
    }
    public function submit(Request $request, int $id): RedirectResponse
    {
        $vp = $this->vpForMaker($request, $id); abort_if(!in_array($vp->status, ['DRAFT','DIKEMBALIKAN']), 403);
        if (!$vp->pcs_account_id || blank($vp->description) || !DB::table('vp_lines')->where('vp_id', $id)->exists() || !DB::table('vp_attachments')->where('vp_id', $id)->exists()) return back()->withErrors(['submit' => 'Lengkapi rekening PCS, uraian, minimal satu penerima, dan minimal satu dokumen pendukung sebelum mengajukan.']);
        $lines = DB::table('vp_lines')->where('vp_id', $id)->get(['ref_no']);
        if ($vp->kind === 'SINGLE' && $lines->count() !== 1) return back()->withErrors(['submit' => 'VP non massal · 1 penerima harus berisi tepat satu penerima.']);
        if ($vp->kind === 'MULTI' && $lines->contains(fn ($line) => trim((string) $line->ref_no) === '')) return back()->withErrors(['submit' => 'Isi nomor referensi bank untuk setiap penerima sebelum mengajukan.']);
        if ($vp->kind !== 'MULTI' && blank($vp->ref_no)) return back()->withErrors(['submit' => 'Isi nomor referensi bank sebelum mengajukan.']);
        DB::transaction(function () use ($request, $id, $vp) {
            $year = now()->year; $month = now()->month;
            DB::table('vp_seq')->insertOrIgnore(['year' => $year, 'month' => $month, 'last' => 0]); // jangan reset penghitung yang sudah ada
            $seq = DB::table('vp_seq')->where(['year' => $year, 'month' => $month])->lockForUpdate()->first();
            $prefix = sprintf('VP/%d/%02d/', $year, $month);
            $maxUsed = (int) DB::table('vp')->where('reg_no', 'like', $prefix.'%')->selectRaw('MAX(CAST(SUBSTRING(reg_no, ?) AS UNSIGNED)) as n', [strlen($prefix) + 1])->value('n');
            $number = max((int) $seq->last, $maxUsed) + 1;
            DB::table('vp_seq')->where(['year' => $year, 'month' => $month])->update(['last' => $number]);
            $reg = $vp->reg_no ?: sprintf('VP/%d/%02d/%04d', $year, $month, $number);
            DB::table('vp')->where('id', $id)->update(['reg_no' => $reg, 'status' => 'DIAJUKAN', 'submitted_at' => now(), 'revision' => $vp->revision + 1]);
            DB::table('vp_history')->insert(['vp_id' => $id, 'user_id' => $request->user()->id, 'action' => 'Diajukan', 'from_status' => $vp->status, 'to_status' => 'DIAJUKAN', 'note' => '', 'at' => now()]);
        });
        $this->audit($request, 'VP_AJUKAN', $id); return redirect()->route('vp.index')->with('ok', 'VP berhasil diajukan ke Checker.');
    }
}
