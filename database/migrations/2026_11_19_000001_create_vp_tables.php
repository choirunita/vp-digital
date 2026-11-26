<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rekening bank PCS yang membayar.
        Schema::create('pcs_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('bank', 40);
            $table->string('account_no', 20);
            $table->string('account_name', 120);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // Rekening penerima. Hanya status ACTIVE yang dapat dipakai di VP.
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('category', 30)->default('Vendor');
            $table->string('bank', 40);
            $table->string('account_no', 20)->index();
            $table->string('account_name', 120);
            $table->string('status', 10)->index(); // PENDING, ACTIVE, REJECTED, INACTIVE
            // Satu rekening (bank + nomor) hanya boleh terdaftar sekali selama PENDING atau ACTIVE.
            $table->string('active_key', 61)->nullable()->unique()
                ->storedAs("CASE WHEN status IN ('PENDING','ACTIVE') THEN CONCAT(bank, '|', account_no) ELSE NULL END");
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->dateTime('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->timestamps();
        });

        // Permintaan perubahan rekening aktif. Berlaku setelah disetujui Checker.
        Schema::create('vendor_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors');
            $table->string('name', 120);
            $table->string('bank', 40);
            $table->string('account_no', 20);
            $table->string('account_name', 120);
            $table->string('reason', 300)->default('');
            $table->string('status', 10)->index(); // PENDING, APPROVED, REJECTED
            $table->foreignId('requested_by')->constrained('users');
            $table->dateTime('requested_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->dateTime('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
        });

        // Penomoran VP/TAHUN/BULAN/URUT, urut ulang setiap bulan.
        Schema::create('vp_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->unsignedInteger('last')->default(0);
            $table->primary(['year', 'month']);
        });

        Schema::create('vps', function (Blueprint $table) {
            $table->id();
            $table->string('reg_no', 20)->nullable()->unique();
            // DRAFT, DIAJUKAN, DIKEMBALIKAN, DIPERIKSA, DISETUJUI, DICETAK, SELESAI, DITOLAK
            $table->string('status', 15)->index();
            $table->string('kind', 6); // SINGLE, MASS
            $table->foreignId('pcs_account_id')->nullable()->constrained('pcs_accounts');
            $table->string('ref_no', 60)->default('');
            $table->date('pay_date')->nullable();
            $table->string('description', 300)->default('');
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedInteger('revision')->default(0);
            $table->string('return_note', 500)->nullable();
            $table->foreignId('maker_id')->constrained('users');
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('checker_id')->nullable()->constrained('users');
            $table->dateTime('checked_at')->nullable();
            $table->foreignId('approver1_id')->nullable()->constrained('users');
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('printed_by')->nullable()->constrained('users');
            $table->dateTime('printed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users');
            $table->dateTime('completed_at')->nullable();
            $table->char('doc_hash', 64)->nullable();
            $table->string('verify_code', 32)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('vp_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vp_id')->constrained('vps')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors');
            // Salinan data rekening saat baris dibuat/diajukan, agar VP yang sudah diajukan
            // tidak berubah bila data master rekening diubah kemudian.
            $table->string('name', 120);
            $table->string('bank', 40);
            $table->string('account_no', 20);
            $table->string('account_name', 120);
            $table->unsignedBigInteger('amount');
            $table->string('note', 120)->default('');
        });

        Schema::create('vp_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vp_id')->constrained('vps')->cascadeOnDelete();
            $table->string('filename', 200);
            $table->string('stored_name', 100);
            $table->unsignedInteger('size');
            $table->char('sha256', 64);
            $table->foreignId('uploaded_by')->constrained('users');
            $table->dateTime('uploaded_at');
        });

        // Riwayat per VP (tampil di tracking). Sengaja tanpa foreign key ke vps,
        // agar riwayat draft yang dihapus tetap tersimpan.
        Schema::create('vp_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vp_id')->index();
            $table->foreignId('user_id')->constrained('users');
            $table->string('action', 200);
            $table->string('from_status', 15)->nullable();
            $table->string('to_status', 15)->nullable();
            $table->string('note', 500)->default('');
            $table->dateTime('at');
        });

        // Jejak audit seluruh aplikasi. Hanya bisa ditambah (lihat migrasi trigger).
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->dateTime('at')->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('username', 60)->nullable();
            $table->string('action', 40)->index();
            $table->string('entity', 30)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->text('detail');
            $table->string('ip', 45)->nullable();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'vp_histories', 'vp_attachments', 'vp_lines', 'vps', 'vp_sequences', 'vendor_changes', 'vendors', 'pcs_accounts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
