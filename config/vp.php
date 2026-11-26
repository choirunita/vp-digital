<?php

return [
    // 1 = VP wajib berlampiran sebelum diajukan.
    'require_attachment' => (bool) env('VP_REQUIRE_ATTACHMENT', true),
    // 1 = akun contoh (seeder) wajib ganti kata sandi saat pertama masuk.
    'seed_force_change' => (bool) env('VP_SEED_FORCE_CHANGE', false),
    'company_name' => env('VP_COMPANY_NAME', 'PT Petrokopindo Cipta Selaras'),
    // Batas percobaan login gagal per nama pengguna + IP.
    'login_max_attempts' => 5,
    'login_decay_seconds' => 600,
];
