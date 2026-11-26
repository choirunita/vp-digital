<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Pencatatan jejak audit. Tabel audit_logs hanya bisa ditambah (dijaga trigger database). */
class Audit
{
    public static function log(string $action, ?string $entity = null, $entityId = null, string $detail = '', ?string $username = null): void
    {
        $u = auth()->user();
        DB::table('audit_logs')->insert([
            'at' => now(),
            'user_id' => $u?->id,
            'username' => $u?->username ?? $username,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId ?: null,
            'detail' => mb_substr($detail, 0, 2000),
            'ip' => request()?->ip(),
        ]);
    }
}
