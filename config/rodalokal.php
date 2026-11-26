<?php

return [
    // Komisi platform dari nilai sewa (sewa + antar), dipotong dari pendapatan mitra.
    'commission_rate' => 0.12,

    // Biaya layanan yang dibayar pelanggan per pesanan.
    'service_fee' => [
        'motor' => 5000,
        'mobil' => 15000,
    ],

    // Batas waktu mitra menjawab pesanan baru.
    'confirm_minutes' => 60,

    // Sewa berjalan tanpa posisi GPS selama ini dianggap "sinyal hilang".
    'signal_loss_minutes' => (int) env('RODALOKAL_SIGNAL_LOSS_MINUTES', 10),
];
