<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor referensi bank per penerima.
 * Dipakai oleh VP "Non massal · banyak penerima" (kind = MULTI): setiap rekening
 * penerima punya nomor referensi transfernya sendiri. Jenis lain tetap memakai vp.ref_no.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('vp_lines', 'ref_no')) {
            Schema::table('vp_lines', function (Blueprint $table) {
                $table->string('ref_no', 100)->default('')->after('account_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('vp_lines', 'ref_no')) {
            Schema::table('vp_lines', function (Blueprint $table) {
                $table->dropColumn('ref_no');
            });
        }
    }
};
