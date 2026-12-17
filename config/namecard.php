<?php

/*
 * SESUAIKAN BAGIAN INI dengan program yang sudah berjalan.
 * Kiri = nama yang dipakai modul, kanan = nama kolom di tabel Anda (null = tidak ada).
 */
return [
    'company' => [
        'model' => 'App\\Models\\Company',
        'fields' => [
            'name' => 'name',
            'address' => 'address',
            'phone' => 'phone',
            'email' => 'email',
            'website' => 'website',
            'logo' => 'logo',        // path di disk public, atau URL
        ],
    ],

    'employee' => [
        'model' => 'App\\Models\\Employee',
        'company_key' => 'company_id',
        'active_key' => 'is_active', // hanya karyawan aktif yang tampil dan dicetak, null = semua
        'fields' => [
            'name' => 'name',
            'code' => 'employee_code',
            'position' => 'position',
            'department' => 'department',
            'phone' => 'phone',
            'photo' => 'photo',      // path di disk public, atau URL
        ],
    ],

    // Kolom pada tabel users.
    'user_company_key' => 'company_id',
    'user_role_key' => 'role',
    // HR: hanya name card perusahaannya sendiri, sesuai paket.
    'allowed_roles' => ['hr'],

    // Superadmin: kelola template, dan buka name card semua perusahaan tanpa batas paket.
    'super_admin_roles' => ['superadmin', 'super_admin'],

    'prefix' => 'name-card',
    'middleware' => ['web', 'auth', 'can:manage-name-card'],

    'admin_prefix' => 'admin/name-card-templates',
    'admin_middleware' => ['web', 'auth', 'can:manage-card-templates'],

    // Paket. 'templates' = jumlah minimal template aktif yang dijanjikan ke pelanggan
    // (halaman superadmin memberi peringatan bila kurang). 'price' hanya teks tampilan;
    // harga asli tetap ditentukan program payment Anda.
    'packages' => [
        'free' => ['name' => 'Gratis', 'templates' => 2],
        'premium' => ['name' => 'Premium', 'templates' => 5, 'price' => 'Rp99.000', 'purchase_url' => '/paket/premium/beli'],
        'full' => ['name' => 'Semua Template', 'templates' => 20, 'price' => 'Rp249.000', 'purchase_url' => '/paket/full/beli'],
    ],

    // Disk untuk gambar yang diunggah dari editor, foto, dan logo.
    'disk' => 'public',

    // Ukuran sisi QR terkecil (mm). Uji dengan ESP32-CAM sebelum diturunkan.
    'qr_min_mm' => 25,
];
