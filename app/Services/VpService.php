<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vendor;
use App\Models\Vp;
use App\Models\VpHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Aturan bisnis VP: penomoran, perpindahan status, pemisahan tugas, sidik jari dokumen. */
class VpService
{
    /** Muat VP lengkap dengan baris, lampiran, riwayat, dan nama penanda tangan. */
    public function load(int $id): ?Vp
    {
        return Vp::with(['lines.vendor', 'attachments', 'histories.user', 'pcsAccount', 'maker', 'checker', 'approver1', 'printer'])->find($id);
    }

    public function recalcTotal(Vp $vp): int
    {
        $total = (int) DB::table('vp_lines')->where('vp_id', $vp->id)->sum('amount');
        $vp->forceFill(['total' => $total])->save();

        return $total;
    }

    public function history(int $vpId, int $userId, string $action, ?string $from, ?string $to, string $note = ''): void
    {
        VpHistory::create([
            'vp_id' => $vpId, 'user_id' => $userId, 'action' => $action,
            'from_status' => $from, 'to_status' => $to, 'note' => $note, 'at' => now(),
        ]);
    }

    /** Nomor VP/TAHUN/BULAN/URUT (bulan WIB), urut ulang setiap bulan. Dipanggil di dalam transaksi. */
    public function nextRegNo(): string
    {
        $jkt = now('Asia/Jakarta');
        $y = $jkt->year;
        $m = $jkt->month;
        DB::table('vp_sequences')->insertOrIgnore(['year' => $y, 'month' => $m, 'last' => 0]);
        DB::table('vp_sequences')->where(['year' => $y, 'month' => $m])->increment('last');
        $n = DB::table('vp_sequences')->where(['year' => $y, 'month' => $m])->lockForUpdate()->value('last');

        return sprintf('VP/%d/%02d/%04d', $y, $m, $n);
    }

    /** Hal yang masih kurang sebelum VP boleh diajukan. */
    public function submitProblems(Vp $vp): array
    {
        $p = [];
        if (! $vp->pcs_account_id) {
            $p[] = 'Pilih rekening bank PCS yang membayar.';
        }
        if (trim($vp->ref_no) === '') {
            $p[] = 'Isi nomor referensi bank.';
        }
        if (! $vp->pay_date) {
            $p[] = 'Isi tanggal pembayaran.';
        }
        if (trim($vp->description) === '') {
            $p[] = 'Isi uraian pembayaran.';
        }
        if ($vp->lines->isEmpty()) {
            $p[] = 'Tambahkan minimal satu penerima.';
        }
        if ($vp->kind === 'SINGLE' && $vp->lines->count() > 1) {
            $p[] = 'VP non massal hanya boleh berisi satu penerima. Ubah jenis menjadi massal atau hapus baris lain.';
        }
        $notActive = $vp->lines->filter(fn ($l) => $l->vendor?->status !== 'ACTIVE')->count();
        if ($notActive) {
            $p[] = "{$notActive} rekening penerima belum disetujui Checker. VP bisa diajukan setelah semua rekening aktif.";
        }
        if (config('vp.require_attachment') && $vp->attachments->isEmpty()) {
            $p[] = 'Lampirkan minimal satu dokumen pendukung (bukti transaksi bank, invoice, atau BAST).';
        }

        return $p;
    }

    public function submit(Vp $vp, User $user): string
    {
        return DB::transaction(function () use ($vp, $user) {
            // Perbarui salinan rekening dari data master terbaru saat diajukan.
            foreach ($vp->lines as $l) {
                $v = Vendor::find($l->vendor_id);
                $l->update(['name' => $v->name, 'bank' => $v->bank, 'account_no' => $v->account_no, 'account_name' => $v->account_name]);
            }
            $first = ! $vp->reg_no;
            $regNo = $vp->reg_no ?: $this->nextRegNo();
            $from = $vp->status;
            $vp->forceFill([
                'reg_no' => $regNo, 'status' => 'DIAJUKAN', 'submitted_at' => now(), 'revision' => $vp->revision + 1,
                'checker_id' => null, 'checked_at' => null, 'approver1_id' => null, 'approved_at' => null, 'return_note' => null,
            ])->save();
            $this->history($vp->id, $user->id, $first ? "Diajukan · nomor {$regNo} terbit" : 'Diajukan ulang setelah perbaikan', $from, 'DIAJUKAN');

            return $regNo;
        });
    }

    public function checkerApprove(Vp $vp, User $user, string $note = ''): void
    {
        DB::transaction(function () use ($vp, $user, $note) {
            $from = $vp->status;
            $vp->forceFill(['status' => 'DIPERIKSA', 'checker_id' => $user->id, 'checked_at' => now()])->save();
            $this->history($vp->id, $user->id, 'Disetujui Checker', $from, 'DIPERIKSA', $note);
        });
    }

    public function returnToMaker(Vp $vp, User $user, string $note, string $byRole): void
    {
        DB::transaction(function () use ($vp, $user, $note, $byRole) {
            $from = $vp->status;
            $vp->forceFill(['status' => 'DIKEMBALIKAN', 'return_note' => $note])->save();
            $this->history($vp->id, $user->id, "Dikembalikan ke Maker oleh {$byRole}", $from, 'DIKEMBALIKAN', $note);
        });
    }

    public function reject(Vp $vp, User $user, string $note): void
    {
        DB::transaction(function () use ($vp, $user, $note) {
            $from = $vp->status;
            $vp->forceFill(['status' => 'DITOLAK', 'return_note' => $note])->save();
            $this->history($vp->id, $user->id, 'Ditolak Approver 1', $from, 'DITOLAK', $note);
        });
    }

    public function approver1Approve(Vp $vp, User $user, string $note = ''): void
    {
        DB::transaction(function () use ($vp, $user, $note) {
            $from = $vp->status;
            $vp->forceFill(['status' => 'DISETUJUI', 'approver1_id' => $user->id, 'approved_at' => now()])->save();
            $fresh = $this->load($vp->id);
            $fresh->forceFill(['doc_hash' => $this->docHash($fresh), 'verify_code' => Str::lower(bin2hex(random_bytes(8)))])->save();
            $this->history($vp->id, $user->id, 'Disetujui Approver 1 · tanda tangan pindaian dibubuhkan, PDF terbit', $from, 'DISETUJUI', $note);
        });
    }

    public function markPrinted(Vp $vp, User $user): void
    {
        DB::transaction(function () use ($vp, $user) {
            $from = $vp->status;
            $vp->forceFill(['status' => 'DICETAK', 'printed_by' => $user->id, 'printed_at' => now()])->save();
            $this->history($vp->id, $user->id, 'Dicetak Sesdir dan diserahkan ke Direktur Utama untuk tanda tangan basah', $from, 'DICETAK');
        });
    }

    public function markCompleted(Vp $vp, User $user, string $note = ''): void
    {
        DB::transaction(function () use ($vp, $user, $note) {
            $from = $vp->status;
            $vp->forceFill(['status' => 'SELESAI', 'completed_by' => $user->id, 'completed_at' => now()])->save();
            $this->history($vp->id, $user->id, 'Dicatat sudah ditandatangani basah Direktur Utama', $from, 'SELESAI', $note);
        });
    }

    /** Isi dokumen yang disahkan: dasar sidik jari SHA-256 dan verifikasi QR. */
    public function canonical(Vp $vp): string
    {
        $t = fn ($d) => $d?->copy()->utc()->format('Y-m-d H:i:s');

        return json_encode([
            'reg_no' => $vp->reg_no, 'revisi' => (int) $vp->revision, 'jenis' => $vp->kind,
            'rekening_pcs' => [$vp->pcsAccount?->bank, $vp->pcsAccount?->account_no],
            'referensi' => $vp->ref_no, 'tanggal' => $vp->pay_date?->format('Y-m-d'),
            'uraian' => $vp->description, 'total' => (int) $vp->total,
            'penerima' => $vp->lines->map(fn ($l) => [$l->name, $l->bank, $l->account_no, $l->account_name, (int) $l->amount])->values()->all(),
            'lampiran' => $vp->attachments->pluck('sha256')->values()->all(),
            'maker' => [(int) $vp->maker_id, $t($vp->submitted_at)],
            'checker' => [(int) $vp->checker_id, $t($vp->checked_at)],
            'approver1' => [(int) $vp->approver1_id, $t($vp->approved_at)],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function docHash(Vp $vp): string
    {
        return hash('sha256', $this->canonical($vp));
    }
}
