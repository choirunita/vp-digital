<?php

namespace App\Services;

use App\Support\Fmt;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/** Membaca daftar penerima VP massal dari CSV (pemisah ; atau ,) atau Excel (.xlsx, lembar pertama). */
class RecipientImporter
{
    private const ALIASES = [
        'name' => ['nama', 'nama penerima', 'nama_penerima', 'penerima', 'name'],
        'bank' => ['bank', 'nama bank', 'nama_bank'],
        'account_no' => ['no_rekening', 'no rekening', 'nomor rekening', 'nomor_rekening', 'rekening', 'norek', 'no. rekening', 'account_no'],
        'account_name' => ['atas_nama', 'atas nama', 'nama rekening', 'nama_rekening', 'account_name'],
        'amount' => ['nominal', 'jumlah', 'nilai', 'amount'],
        'category' => ['kategori', 'category'],
        'note' => ['keterangan', 'catatan', 'note'],
    ];

    public const MAX_ROWS = 2000;

    /** @return array<int, array{name:string,bank:string,account_no:string,account_name:string,account_name_given:bool,amount:int,category:string,note:string}> */
    public function parse(UploadedFile $file): array
    {
        $raw = $this->readRows($file);
        if (count($raw) < 2) {
            throw new RuntimeException('Berkas kosong atau hanya berisi judul kolom.');
        }
        $idx = $this->mapHeader($raw[0]);
        $rows = [];
        $errors = [];
        foreach (array_slice($raw, 1) as $i => $cells) {
            $line = $i + 2;
            $get = fn (string $k) => isset($idx[$k]) ? ($cells[$idx[$k]] ?? '') : '';
            $name = trim((string) $get('name'));
            $acctRaw = $get('account_no');
            if ($name === '' && trim((string) $acctRaw) === '') {
                continue; // baris kosong
            }
            $bank = trim((string) $get('bank'));
            $accountNo = is_float($acctRaw) || is_int($acctRaw) ? sprintf('%.0f', $acctRaw) : preg_replace("/[\\s.'-]/", '', (string) $acctRaw);
            $amount = Fmt::parseAmount($get('amount'));
            if ($name === '') {
                $errors[] = "baris {$line}: nama kosong";
            }
            if ($bank === '') {
                $errors[] = "baris {$line}: bank kosong";
            }
            if (! preg_match('/^\d{6,20}$/', $accountNo)) {
                $errors[] = "baris {$line}: nomor rekening \"{$accountNo}\" tidak valid";
            }
            if (! $amount || $amount <= 0) {
                $errors[] = "baris {$line}: nominal tidak valid";
            }
            $an = trim((string) $get('account_name'));
            $cat = trim((string) $get('category'));
            $rows[] = [
                'name' => mb_substr($name, 0, 120),
                'bank' => mb_substr($bank, 0, 40),
                'account_no' => $accountNo,
                'account_name' => mb_substr($an !== '' ? $an : $name, 0, 120),
                'account_name_given' => $an !== '',
                'amount' => (int) $amount,
                'category' => in_array($cat, Fmt::CATEGORIES, true) ? $cat : 'Karyawan',
                'note' => mb_substr(trim((string) $get('note')), 0, 120),
            ];
        }
        if ($errors) {
            throw new RuntimeException('Berkas tidak diproses karena '.count($errors).' galat: '.implode('; ', array_slice($errors, 0, 8)).(count($errors) > 8 ? '; …' : '').'. Perbaiki lalu unggah lagi.');
        }
        if (! $rows) {
            throw new RuntimeException('Tidak ada baris penerima yang terbaca.');
        }
        if (count($rows) > self::MAX_ROWS) {
            throw new RuntimeException('Maksimal '.number_format(self::MAX_ROWS, 0, ',', '.').' penerima per VP.');
        }

        return $rows;
    }

    private function mapHeader(array $cells): array
    {
        $idx = [];
        foreach ($cells as $i => $c) {
            $h = preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $c)));
            foreach (self::ALIASES as $k => $names) {
                if (in_array($h, $names, true) && ! isset($idx[$k])) {
                    $idx[$k] = $i;
                }
            }
        }
        $missing = array_filter(['name', 'bank', 'account_no', 'amount'], fn ($k) => ! isset($idx[$k]));
        if ($missing) {
            throw new RuntimeException('Kolom wajib tidak ditemukan: '.implode(', ', array_map(fn ($k) => self::ALIASES[$k][0], $missing)).'. Gunakan template yang disediakan.');
        }

        return $idx;
    }

    private function readRows(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (in_array($ext, ['csv', 'txt'], true)) {
            $text = preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($file->getRealPath()));
            $lines = array_values(array_filter(preg_split('/\r?\n/', $text), fn ($l) => trim($l) !== ''));
            if (! $lines) {
                return [];
            }
            $sep = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';

            return array_map(fn ($l) => str_getcsv($l, $sep, '"', ''), $lines);
        }
        if ($ext === 'xlsx') {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $sheet = $reader->load($file->getRealPath())->getSheet(0);
            $rows = [];
            foreach ($sheet->toArray(null, true, false, false) as $r) {
                if (count(array_filter($r, fn ($v) => $v !== null && $v !== '')) === 0) {
                    continue;
                }
                $rows[] = $r;
            }

            return $rows;
        }
        throw new RuntimeException('Format berkas tidak didukung. Gunakan .csv atau .xlsx (Excel 2007 ke atas).');
    }
}
