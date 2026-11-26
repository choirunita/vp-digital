<?php

namespace App\Support;

use Carbon\Carbon;

/** Format angka, tanggal, label status dan peran. */
class Fmt
{
    public const ROLES = [
        'maker' => 'Maker',
        'checker' => 'Checker',
        'approver1' => 'Approver 1',
        'approver2' => 'Approver 2',
        'sesdir' => 'Sesdir',
        'admin' => 'Admin',
        'guest' => 'Guest',
    ];

    public const STATUS = [
        'DRAFT' => ['label' => 'Draft', 'cls' => 'st-draft'],
        'DIAJUKAN' => ['label' => 'Menunggu Checker', 'cls' => 'st-wait'],
        'DIKEMBALIKAN' => ['label' => 'Dikembalikan ke Maker', 'cls' => 'st-return'],
        'DIPERIKSA' => ['label' => 'Menunggu Approver 1', 'cls' => 'st-wait'],
        'DISETUJUI' => ['label' => 'Disetujui · siap cetak', 'cls' => 'st-ok'],
        'DICETAK' => ['label' => 'Dicetak · ke Direktur Utama', 'cls' => 'st-ok'],
        'SELESAI' => ['label' => 'Selesai', 'cls' => 'st-done'],
        'DITOLAK' => ['label' => 'Ditolak', 'cls' => 'st-reject'],
    ];

    public const VENDOR_STATUS = [
        'PENDING' => ['label' => 'Menunggu persetujuan Checker', 'cls' => 'st-wait'],
        'ACTIVE' => ['label' => 'Aktif', 'cls' => 'st-ok'],
        'REJECTED' => ['label' => 'Ditolak', 'cls' => 'st-reject'],
        'INACTIVE' => ['label' => 'Nonaktif', 'cls' => 'st-draft'],
    ];

    public const CATEGORIES = ['Vendor', 'Karyawan', 'Rekening sendiri', 'Lainnya'];

    public const BANKS = ['BNI', 'Mandiri', 'BRI', 'BSI', 'BCA', 'BTN', 'CIMB Niaga', 'Permata', 'Danamon', 'Bank Jatim', 'Lainnya'];

    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private const MONTHS_LONG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public static function angka($n): string
    {
        return number_format((float) ($n ?? 0), 0, ',', '.');
    }

    public static function rupiah($n): string
    {
        return 'Rp '.self::angka($n);
    }

    /** Ubah teks nominal ("1.250.000", "1250000", "Rp 1.250.000,00") menjadi rupiah bulat; null bila tidak valid. */
    public static function parseAmount($v): ?int
    {
        if (is_int($v)) {
            return $v;
        }
        if (is_float($v)) {
            return (int) round($v);
        }
        $s = preg_replace('/[Rp\s]/i', '', (string) $v);
        $s = preg_replace('/,\d{1,2}$/', '', $s);
        $s = str_replace(['.', ','], '', $s);

        return preg_match('/^\d{1,15}$/', $s) ? (int) $s : null;
    }

    private const SATUAN = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    private static function terbilangInt(int $n): string
    {
        if ($n < 12) {
            return self::SATUAN[$n];
        }
        if ($n < 20) {
            return self::terbilangInt($n - 10).' belas';
        }
        if ($n < 100) {
            return self::terbilangInt(intdiv($n, 10)).' puluh'.($n % 10 ? ' '.self::terbilangInt($n % 10) : '');
        }
        if ($n < 200) {
            return 'seratus'.($n - 100 ? ' '.self::terbilangInt($n - 100) : '');
        }
        if ($n < 1000) {
            return self::terbilangInt(intdiv($n, 100)).' ratus'.($n % 100 ? ' '.self::terbilangInt($n % 100) : '');
        }
        if ($n < 2000) {
            return 'seribu'.($n - 1000 ? ' '.self::terbilangInt($n - 1000) : '');
        }
        foreach ([[1_000_000_000_000, 'triliun'], [1_000_000_000, 'miliar'], [1_000_000, 'juta'], [1000, 'ribu']] as [$unit, $word]) {
            if ($n >= $unit) {
                return self::terbilangInt(intdiv($n, $unit)).' '.$word.($n % $unit ? ' '.self::terbilangInt($n % $unit) : '');
            }
        }

        return '';
    }

    public static function terbilang($n): string
    {
        $n = (int) $n;
        if ($n <= 0) {
            return 'Nol rupiah';
        }
        $t = trim(preg_replace('/\s+/', ' ', self::terbilangInt($n)));

        return ucfirst($t).' rupiah';
    }

    /** Nomor rekening tersamar untuk Guest. */
    public static function mask($no): string
    {
        $s = (string) $no;

        return strlen($s) <= 4 ? $s : '•••• '.substr($s, -4);
    }

    /** Nomor rekening sesuai peran yang melihat: Guest melihat versi tersamar. */
    public static function show($no): string
    {
        return auth()->user()?->role === 'guest' ? self::mask($no) : (string) $no;
    }

    /** Waktu server (UTC) ditampilkan dalam WIB, misalnya "11 Nov 2026, 13:20". */
    public static function wib($ts, bool $withTime = true): string
    {
        if (! $ts) {
            return '';
        }
        $d = ($ts instanceof Carbon ? $ts->copy() : Carbon::parse($ts, 'UTC'))->setTimezone('Asia/Jakarta');
        $s = $d->format('d').' '.self::MONTHS[$d->month - 1].' '.$d->year;

        return $withTime ? $s.', '.$d->format('H:i') : $s;
    }

    /** Tanggal kalender (tanpa zona waktu), misalnya "11 November 2026". */
    public static function tanggal($date): string
    {
        if (! $date) {
            return '';
        }
        $d = $date instanceof Carbon ? $date : Carbon::parse($date);

        return $d->day.' '.self::MONTHS_LONG[$d->month - 1].' '.$d->year;
    }

    public static function status(string $s): array
    {
        return self::STATUS[$s] ?? ['label' => $s, 'cls' => 'st-draft'];
    }

    public static function vendorStatus(string $s): array
    {
        return self::VENDOR_STATUS[$s] ?? ['label' => $s, 'cls' => 'st-draft'];
    }
}
