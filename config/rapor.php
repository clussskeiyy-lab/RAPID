<?php

return [
    // Pendaftaran akun mandiri di halaman masuk. Bawaan: tertutup (hanya terbuka saat belum ada akun sama sekali,
    // untuk membuat operator pertama). Akun lain dibuat oleh operator sekolah.
    'pendaftaran_terbuka' => (bool) env('RAPOR_PENDAFTARAN_TERBUKA', false),

    // Penguncian sementara setelah gagal masuk berulang (per username dan alamat IP).
    'maks_gagal_masuk' => (int) env('RAPOR_MAKS_GAGAL_MASUK', 5),
    'kunci_menit' => (int) env('RAPOR_KUNCI_MENIT', 15),

    // Panjang minimal kata sandi.
    'sandi_min' => (int) env('RAPOR_SANDI_MIN', 10),

    // Cadangan otomatis (zip database) disimpan di storage/app/private/cadangan.
    'cadangan_otomatis' => (bool) env('RAPOR_CADANGAN_OTOMATIS', true),
    'cadangan_simpan' => (int) env('RAPOR_CADANGAN_SIMPAN', 14),
];
