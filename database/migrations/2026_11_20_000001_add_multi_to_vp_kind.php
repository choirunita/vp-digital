<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menambahkan jenis VP "MULTI" (non massal · banyak penerima) ke kolom vp.kind.
 * Sebelumnya kolom ini ENUM('SINGLE','MASS') sehingga menyimpan MULTI menghasilkan
 * error "Data truncated for column 'kind'".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            DB::statement("ALTER TABLE `vp` MODIFY `kind` ENUM('SINGLE','MULTI','MASS') NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            DB::statement("UPDATE `vp` SET `kind` = 'SINGLE' WHERE `kind` = 'MULTI'");
            DB::statement("ALTER TABLE `vp` MODIFY `kind` ENUM('SINGLE','MASS') NOT NULL");
        }
    }
};
