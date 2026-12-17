<?php

return [
    // Absen dibuka sekian menit sebelum shift mulai, ditutup sekian menit setelah selesai.
    'open_before_minutes' => 180,
    'close_after_minutes' => 360,

    // Scan ulang sebelum jeda ini tidak dianggap absen pulang.
    'min_gap_minutes' => 30,

    // Batas umur scan offline yang masih diterima, dan toleransi jam alat yang terlalu cepat.
    'offline_max_days' => 3,
    'clock_skew_minutes' => 5,
];
