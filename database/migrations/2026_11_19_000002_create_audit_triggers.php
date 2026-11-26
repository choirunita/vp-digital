<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/*
 * Jejak audit dan riwayat VP tidak dapat diubah atau dihapus, oleh siapa pun yang memakai aplikasi.
 *
 * Catatan MySQL: bila binary logging aktif (bawaan MySQL 8), pengguna database tanpa hak SUPER
 * hanya bisa membuat trigger bila log_bin_trust_function_creators = 1. Lihat README.
 */
return new class extends Migration
{
    private array $tables = ['audit_logs', 'vp_histories'];

    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        foreach ($this->tables as $t) {
            if (in_array($driver, ['mysql', 'mariadb'])) {
                try {
                    DB::unprepared("CREATE TRIGGER {$t}_no_update BEFORE UPDATE ON {$t} FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$t} tidak boleh diubah'");
                    DB::unprepared("CREATE TRIGGER {$t}_no_delete BEFORE DELETE ON {$t} FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$t} tidak boleh dihapus'");
                } catch (QueryException $e) {
                    if (str_contains($e->getMessage(), '1419')) {
                        throw new RuntimeException("Trigger jejak audit tidak dapat dibuat: binary logging MySQL aktif dan pengguna database tidak memiliki hak SUPER.\n"
                            .'Minta DBA menjalankan sekali: SET GLOBAL log_bin_trust_function_creators = 1; (dan tambahkan log_bin_trust_function_creators=1 di my.cnf), lalu ulangi: php artisan migrate --force', 0, $e);
                    }
                    throw $e;
                }
            } elseif ($driver === 'sqlite') {
                DB::unprepared("CREATE TRIGGER {$t}_no_update BEFORE UPDATE ON {$t} BEGIN SELECT RAISE(ABORT, '{$t} tidak boleh diubah'); END");
                DB::unprepared("CREATE TRIGGER {$t}_no_delete BEFORE DELETE ON {$t} BEGIN SELECT RAISE(ABORT, '{$t} tidak boleh dihapus'); END");
            } else {
                throw new RuntimeException("Trigger jejak audit belum disiapkan untuk database {$driver}.");
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $t) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$t}_no_update");
            DB::unprepared("DROP TRIGGER IF EXISTS {$t}_no_delete");
        }
    }
};
