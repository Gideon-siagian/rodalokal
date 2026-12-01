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

    // Pesanan dari pelanggan yang KTP-nya belum diperiksa batal otomatis setelah sekian jam (atau saat tanggal ambil tiba).
    'kyc_hold_hours' => (int) env('RODALOKAL_KYC_HOLD_HOURS', 24),

    // Sewa berjalan tanpa posisi GPS selama ini dianggap "sinyal hilang".
    'signal_loss_minutes' => (int) env('RODALOKAL_SIGNAL_LOSS_MINUTES', 10),

    // Pengembalian yang tidak dikonfirmasi mitra dalam jam ini dikonfirmasi otomatis.
    'return_auto_confirm_hours' => (int) env('RODALOKAL_RETURN_AUTO_CONFIRM_HOURS', 24),

    // Pelanggan punya waktu sekian jam untuk menanggapi klaim kerusakan; bila diam, klaim dianggap diterima.
    'claim_response_hours' => (int) env('RODALOKAL_CLAIM_RESPONSE_HOURS', 48),

    // Lama checkout menunggu kunci kendaraan yang sedang dipakai checkout lain.
    'booking_lock_wait_seconds' => (int) env('RODALOKAL_BOOKING_LOCK_WAIT_SECONDS', 5),

    // Kotak surat demo /dev/surat: simpan & tampilkan email terkirim. Bawaan: aktif hanya di APP_ENV=local.
    'mail_preview' => (bool) env('RODALOKAL_MAIL_PREVIEW', env('APP_ENV', 'production') === 'local'),
];
