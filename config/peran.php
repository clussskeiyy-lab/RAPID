<?php
/**
 * Hak akses per peran akun. "akses" = segmen URL pertama yang boleh dibuka, "menu" = isi menu samping.
 * '*' berarti semua. Operator yang mengelola data akun lain dan Kepala Sekolah yang melihat data (hanya baca)
 * bekerja dengan hak akses Wali Kelas pada data akun yang dibuka.
 */
return [
    'Operator Sekolah' => [
        'akses' => ['', 'profil', 'operator'],
        'menu' => ['', 'operator', 'profil'],
    ],
    'Kepala Sekolah' => [
        'akses' => ['', 'profil', 'pantau'],
        'menu' => ['', 'profil'],
    ],
    'Wali Kelas' => [
        'akses' => '*',
        'menu' => ['', 'profil', 'siswa', 'nilai', 'catatan', 'mapel', 'projek', 'leger', 'buku-induk', 'grafik', 'soal'],
    ],
    'Guru Mapel' => ['akses' => ['', 'mengajar'], 'menu' => ['']],
    // Selalu boleh untuk semua peran.
    'selalu' => ['keluar', 'kelola', 'masuk', 'sandi'],
];
