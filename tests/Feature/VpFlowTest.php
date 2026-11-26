<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorChange;
use App\Models\Vp;
use App\Models\VpAttachment;
use App\Services\VpService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Uji alur lengkap VP Digital pada database MySQL sungguhan (vp_digital_test).
 * Jalankan: php artisan test
 */
class VpFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(); // data contoh, ditulis ke disk palsu
    }

    private function as(string $role): User
    {
        return User::where('role', $role)->first();
    }

    private function vp(int $id): Vp
    {
        return Vp::findOrFail($id);
    }

    private function newDraft(string $kind = 'SINGLE'): int
    {
        $r = $this->actingAs($this->as('maker'))->post('/vp/baru', ['kind' => $kind]);
        preg_match('#/vp/(\d+)/ubah#', $r->headers->get('Location'), $m);

        return (int) $m[1];
    }

    private function fillDraft(int $id, string $kind = 'SINGLE'): void
    {
        $this->actingAs($this->as('maker'))->post("/vp/{$id}/ubah", [
            'kind' => $kind, 'pcs_account_id' => DB::table('pcs_accounts')->value('id'),
            'ref_no' => '20261119000000000001', 'pay_date' => '2026-11-19', 'description' => 'Uji alur',
        ])->assertRedirect();
    }

    private function attachPdf(int $id): void
    {
        $this->actingAs($this->as('maker'))->post("/vp/{$id}/lampiran", ['files' => [UploadedFile::fake()->createWithContent('bukti.pdf', '%PDF-1.4 uji')]])->assertRedirect();
    }

    public function test_login_salah_ditolak_dicatat_dan_dibatasi_5_kali(): void
    {
        $this->post('/login', ['username' => 'maker', 'password' => 'salah'])->assertStatus(401);
        $this->assertDatabaseHas('audit_logs', ['action' => 'LOGIN_GAGAL', 'username' => 'maker']);
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['username' => 'maker', 'password' => 'salah']);
        }
        // Percobaan ke-6, bahkan dengan sandi benar, diblokir sementara.
        $this->post('/login', ['username' => 'maker', 'password' => 'Maker@2026'])->assertStatus(429);
        $this->assertGuest();
        $this->post('/login', ['username' => 'checker', 'password' => 'Checker@2026'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_alur_lengkap_non_massal_sampai_cetak_dan_verifikasi_qr(): void
    {
        $maker = $this->as('maker');
        $id = $this->newDraft();
        $this->fillDraft($id);
        $vendor = Vendor::where('status', 'ACTIVE')->first();
        $this->actingAs($maker)->post("/vp/{$id}/baris", ['vendor_id' => $vendor->id, 'amount' => '12.500.000']);
        $this->assertSame(12500000, $this->vp($id)->total);

        // Belum ada lampiran: belum bisa diajukan.
        $this->actingAs($maker)->post("/vp/{$id}/ajukan");
        $this->assertSame('DRAFT', $this->vp($id)->status);

        $this->attachPdf($id);
        $this->actingAs($maker)->post("/vp/{$id}/ajukan")->assertRedirect("/vp/{$id}");
        $v1 = $this->vp($id);
        $this->assertSame('DIAJUKAN', $v1->status);
        $this->assertMatchesRegularExpression('#^VP/\d{4}/\d{2}/\d{4}$#', $v1->reg_no);

        // Terkunci setelah diajukan; Maker tidak boleh membuka halaman persetujuan.
        $this->actingAs($maker)->post("/vp/{$id}/baris", ['vendor_id' => $vendor->id, 'amount' => '1000'])->assertStatus(409);
        $this->actingAs($maker)->get('/persetujuan')->assertStatus(403);

        // Checker wajib memberi catatan saat mengembalikan.
        $checker = $this->as('checker');
        $this->actingAs($checker)->post("/vp/{$id}/checker", ['action' => 'kembalikan', 'note' => ''])->assertStatus(400);
        $this->actingAs($checker)->post("/vp/{$id}/checker", ['action' => 'kembalikan', 'note' => 'Nominal tidak sesuai invoice']);
        $this->assertSame('DIKEMBALIKAN', $this->vp($id)->status);

        // Maker memperbaiki dan mengajukan ulang: nomor tetap, revisi naik.
        $this->actingAs($maker)->post("/vp/{$id}/baris", ['vendor_id' => $vendor->id, 'amount' => '12.000.000']);
        $this->actingAs($maker)->post("/vp/{$id}/ajukan");
        $v2 = $this->vp($id);
        $this->assertSame(['DIAJUKAN', $v1->reg_no, 2, 12000000], [$v2->status, $v2->reg_no, $v2->revision, $v2->total]);

        $this->actingAs($checker)->post("/vp/{$id}/checker", ['action' => 'setujui']);
        $this->assertSame('DIPERIKSA', $this->vp($id)->status);

        // Approver 1 menyetujui beberapa VP sekaligus.
        $seeded = Vp::where('status', 'DIPERIKSA')->where('id', '!=', $id)->value('id');
        $this->actingAs($this->as('approver1'))->post('/persetujuan/massal', ['ids' => [$id, $seeded]])->assertRedirect('/persetujuan');
        $v3 = $this->vp($id);
        $this->assertSame('DISETUJUI', $v3->status);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $v3->doc_hash);
        $this->assertSame('DISETUJUI', $this->vp($seeded)->status);

        // PDF bertanda tangan untuk Sesdir, satuan dan beberapa VP sekaligus.
        $sesdir = $this->as('sesdir');
        $pdf = $this->actingAs($sesdir)->get("/vp/{$id}/pdf");
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->actingAs($sesdir)->post('/cetak/pdf', ['ids' => [$id, $seeded]])->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($sesdir)->post('/cetak/tandai', ['ids' => [$id], 'action' => 'dicetak']);
        $this->assertSame('DICETAK', $this->vp($id)->status);
        $this->actingAs($sesdir)->post('/cetak/tandai', ['ids' => [$id], 'action' => 'selesai']);
        $this->assertSame('SELESAI', $this->vp($id)->status);

        // Verifikasi QR: cocok, lalu terdeteksi bila data diubah langsung di database.
        auth()->logout();
        $this->get("/v/{$v3->verify_code}")->assertSee('isinya cocok');
        DB::table('vp_lines')->where('vp_id', $id)->increment('amount');
        DB::table('vps')->where('id', $id)->increment('total');
        $this->get("/v/{$v3->verify_code}")->assertSee('data VP berubah');
    }

    public function test_pemisahan_tugas_dan_status_yang_salah_ditolak(): void
    {
        // Admin tidak dapat menyetujui VP; Approver 1 tidak bisa menyetujui VP yang belum diperiksa.
        $diajukan = Vp::where('status', 'DIAJUKAN')->value('id');
        $this->actingAs($this->as('admin'))->post("/vp/{$diajukan}/checker", ['action' => 'setujui'])->assertStatus(403);
        $this->actingAs($this->as('approver1'))->post("/vp/{$diajukan}/approver1", ['action' => 'setujui'])->assertStatus(409);
        // Approver 1 wajib memberi catatan saat menolak.
        $diperiksa = Vp::where('status', 'DIPERIKSA')->value('id');
        $this->actingAs($this->as('approver1'))->post("/vp/{$diperiksa}/approver1", ['action' => 'tolak', 'note' => ''])->assertStatus(400);
        $this->actingAs($this->as('approver1'))->post("/vp/{$diperiksa}/approver1", ['action' => 'tolak', 'note' => 'Tidak ada anggaran']);
        $this->assertSame('DITOLAK', $this->vp($diperiksa)->status);
        // Maker lain tidak dapat melihat VP milik Maker pertama.
        $other = User::create(['username' => 'maker2', 'password' => 'Maker2@2026', 'full_name' => 'Maker Dua', 'role' => 'maker']);
        $this->actingAs($other)->get("/vp/{$diajukan}")->assertStatus(403);
    }

    public function test_vp_massal_dari_csv_rekening_baru_menahan_pengajuan(): void
    {
        $maker = $this->as('maker');
        $id = $this->newDraft('MASS');
        $this->fillDraft($id, 'MASS');
        $csv = "nama;bank;no_rekening;nominal\nOperator Contoh 01;BRI;9800000137;300.000\nPekerja Baru;BNI;1112223334;250000\n";
        $this->actingAs($maker)->post("/vp/{$id}/unggah", ['file' => UploadedFile::fake()->createWithContent('massal.csv', $csv), 'mode' => 'replace']);
        $this->assertSame(550000, $this->vp($id)->total);
        $pending = Vendor::where('account_no', '1112223334')->first();
        $this->assertSame('PENDING', $pending->status);

        $this->attachPdf($id);
        $this->actingAs($maker)->post("/vp/{$id}/ajukan");
        $this->assertSame('DRAFT', $this->vp($id)->status, 'tertahan karena rekening belum aktif');

        // Maker tidak dapat menyetujui rekening; Checker dapat.
        $this->actingAs($maker)->post("/rekening/{$pending->id}/tinjau", ['action' => 'setujui'])->assertStatus(403);
        $this->actingAs($this->as('checker'))->post("/rekening/{$pending->id}/tinjau", ['action' => 'setujui']);
        $this->assertSame('ACTIVE', $pending->fresh()->status);

        $this->actingAs($maker)->post("/vp/{$id}/ajukan");
        $this->assertSame('DIAJUKAN', $this->vp($id)->status);
    }

    public function test_vp_massal_dari_excel(): void
    {
        $id = $this->newDraft('MASS');
        $ss = new Spreadsheet;
        $ss->getActiveSheet()->fromArray([['nama', 'bank', 'no_rekening', 'nominal'], ['Operator Contoh 02', 'Mandiri', '9800000274', 150000], ['Operator Contoh 03', 'BSI', '9800000411', 175000]]);
        $tmp = tempnam(sys_get_temp_dir(), 'vp').'.xlsx';
        (new Xlsx($ss))->save($tmp);
        $this->actingAs($this->as('maker'))->post("/vp/{$id}/unggah", ['file' => new UploadedFile($tmp, 'penerima.xlsx', null, null, true), 'mode' => 'replace']);
        $this->assertSame(325000, $this->vp($id)->total);
        $this->assertSame(2, DB::table('vp_lines')->where('vp_id', $id)->count());
    }

    public function test_unggah_massal_ditolak_bila_tidak_sesuai_registrasi(): void
    {
        $id = $this->newDraft('MASS');
        $send = function (string $csv) use ($id) {
            $this->actingAs($this->as('maker'))->post("/vp/{$id}/unggah", ['file' => UploadedFile::fake()->createWithContent('cek.csv', $csv), 'mode' => 'replace']);

            return DB::table('vp_lines')->where('vp_id', $id)->count();
        };
        $this->assertSame(0, $send("nama;bank;no_rekening;nominal\nNama Lain Sekali;BRI;9800000137;300000\n"), 'nama berbeda ditolak');
        $this->assertSame(0, $send("nama;bank;no_rekening;atas_nama;nominal\nOperator Contoh 01;BRI;9800000137;Orang Lain;300000\n"), 'atas nama berbeda ditolak');
        $this->assertSame(0, $send("nama;bank;no_rekening;nominal\nOperator Contoh 01;Mandiri;9800000137;300000\n"), 'bank berbeda ditolak');
        $this->assertDatabaseHas('audit_logs', ['action' => 'VP_UNGGAH_DITOLAK', 'entity_id' => $id]);
        $this->assertSame(1, $send("nama;bank;no_rekening;nominal\noperator  contoh 01;BRI;9800000137;300000\n"), 'beda huruf besar/spasi tetap diterima');
    }

    public function test_checker_rincian_massal_setujui_per_baris_dan_pratinjau_lampiran(): void
    {
        $checker = $this->as('checker');
        $mass = Vp::where('status', 'DIAJUKAN')->where('kind', 'MASS')->first();
        $first = DB::table('vp_lines')->where('vp_id', $mass->id)->orderBy('id')->value('name');
        $this->actingAs($checker)->get('/persetujuan')->assertOk()->assertSee('lihat rincian')->assertSee($first)->assertSee("/vp/{$mass->id}/checker", false);

        $att = VpAttachment::where('vp_id', $mass->id)->first();
        $this->actingAs($checker)->get("/vp/{$mass->id}")->assertSee('Pratinjau:');
        $pv = $this->actingAs($checker)->get("/vp/{$mass->id}/lampiran/{$att->id}?lihat=1");
        $pv->assertOk();
        $this->assertStringStartsWith('inline', $pv->headers->get('Content-Disposition'));
        $this->assertSame('SAMEORIGIN', $pv->headers->get('X-Frame-Options'));
        $dl = $this->actingAs($checker)->get("/vp/{$mass->id}/lampiran/{$att->id}");
        $this->assertStringStartsWith('attachment', $dl->headers->get('Content-Disposition'));

        $this->actingAs($checker)->post("/vp/{$mass->id}/checker", ['action' => 'setujui']);
        $this->assertSame('DIPERIKSA', $this->vp($mass->id)->status);
    }

    public function test_perubahan_rekening_berlaku_setelah_disetujui_checker(): void
    {
        $v = Vendor::where('status', 'ACTIVE')->where('name', 'like', 'PT Awan%')->first();
        $this->actingAs($this->as('maker'))->post("/rekening/{$v->id}/ubah", ['name' => $v->name, 'category' => $v->category, 'bank' => 'BNI', 'account_no' => '5556667778', 'account_name' => $v->account_name, 'reason' => 'Vendor pindah bank']);
        $this->assertSame($v->account_no, $v->fresh()->account_no, 'belum berubah');
        $c = VendorChange::where('vendor_id', $v->id)->where('status', 'PENDING')->first();
        $this->actingAs($this->as('checker'))->post("/rekening/perubahan/{$c->id}/tinjau", ['action' => 'setujui']);
        $this->assertSame('5556667778', $v->fresh()->account_no);
    }

    public function test_jejak_audit_dan_riwayat_tidak_dapat_diubah_atau_dihapus(): void
    {
        try {
            DB::table('audit_logs')->update(['detail' => 'x']);
            $this->fail('audit_logs seharusnya tidak bisa diubah');
        } catch (QueryException $e) {
            $this->assertStringContainsString('tidak boleh diubah', $e->getMessage());
        }
        try {
            DB::table('vp_histories')->delete();
            $this->fail('vp_histories seharusnya tidak bisa dihapus');
        } catch (QueryException $e) {
            $this->assertStringContainsString('tidak boleh dihapus', $e->getMessage());
        }
    }

    public function test_hapus_draft_tetap_menyimpan_riwayat(): void
    {
        $id = $this->newDraft();
        $this->actingAs($this->as('maker'))->post("/vp/{$id}/hapus")->assertRedirect('/vp');
        $this->assertNull(Vp::find($id));
        $this->assertDatabaseHas('vp_histories', ['vp_id' => $id, 'action' => 'Draft dibuat']);
    }

    public function test_guest_hanya_melihat_dan_rekening_disamarkan(): void
    {
        $g = $this->as('guest');
        $page = $this->actingAs($g)->get('/rekening');
        $page->assertOk()->assertDontSee('9900004410')->assertSee('•••• ');
        $this->actingAs($g)->post('/vp/baru', ['kind' => 'SINGLE'])->assertStatus(403);
        $att = VpAttachment::first();
        $this->actingAs($g)->get("/vp/{$att->vp_id}/lampiran/{$att->id}")->assertStatus(403);
    }

    public function test_admin_reset_sandi_memaksa_ganti_dan_tercatat(): void
    {
        $maker = $this->as('maker');
        $this->actingAs($this->as('admin'))->post("/admin/pengguna/{$maker->id}", ['action' => 'reset'])->assertRedirect('/admin/pengguna');
        $temp = session('tempPw')['pw'];
        $this->assertDatabaseHas('audit_logs', ['action' => 'PENGGUNA_RESET_SANDI', 'entity_id' => $maker->id]);
        auth()->logout();
        $this->post('/login', ['username' => 'maker', 'password' => $temp])->assertRedirect('/');
        $this->get('/vp')->assertRedirect('/profil');
        $this->post('/profil/kata-sandi', ['old_pw' => $temp, 'new_pw' => 'BaruSekali2026', 'new_pw2' => 'BaruSekali2026'])->assertRedirect('/profil');
        $this->get('/vp')->assertOk();
    }

    public function test_hash_dokumen_konsisten_dengan_data(): void
    {
        $svc = app(VpService::class);
        $vp = $svc->load(Vp::where('status', 'DISETUJUI')->value('id'));
        $this->assertSame($vp->doc_hash, $svc->docHash($vp));
    }
}
