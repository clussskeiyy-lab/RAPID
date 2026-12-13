# Perubahan v16 (keamanan dan penyederhanaan)

## Keamanan
- `APP_DEBUG=false`, `APP_ENV=production`, sesi dienkripsi dan berakhir saat peramban ditutup (bawaan baru).
- Pendaftaran akun mandiri ditutup; hanya operator pertama yang bisa dibuat saat instalasi kosong.
- Kata sandi: minimal 10 karakter, huruf dan angka, bukan username, bukan sandi umum. Berlaku di login, operator, dan perintah `operator:buat`.
- Halaman **Kata sandi** untuk semua peran. Akun lama dan sandi baru dari operator wajib diganti saat pertama masuk.
- Penguncian login (5 gagal = 15 menit per username dan IP), waktu proses seragam untuk username yang tidak ada.
- Riwayat perubahan (tabel `log_audit`) ditampilkan di halaman Operator sekolah.
- Cadangan otomatis dan perintah `rapor:cadangan`; pemeriksaan `rapor:periksa`.
- Header keamanan (X-Frame-Options, nosniff, Referrer-Policy, CSP dasar, no-store, HSTS pada HTTPS).
- Pembaca Excel: batas ukuran isi zip 40 MB per bagian, DOCTYPE/ENTITY ditolak, tanpa akses jaringan XML.
- `/soal/unduh` dibatasi 20 per menit; catatan materi soal maksimal 3000 karakter.
- Logout menghapus sesi sepenuhnya.
- `.htaccess` pelindung (arahkan ke `public`, tolak `.env`, database, kode).
- `robots.txt` melarang pengindeksan.

## Penyederhanaan tampilan
- Login satu langkah (username dan kata sandi). Kelas dibuka otomatis (kelas dengan siswa terbanyak) dan bisa diganti dari bagian atas.
- Menu samping Wali Kelas dikelompokkan: Data kelas, Penilaian, Rekap dan cetak, Projek P5. Menggantikan "Menu lainnya" dan blok "Semua fitur kelas" di beranda (isi menunya sama, tidak ada yang dihapus).
- Menu Projek P5 bisa disembunyikan lewat Mapel & KKTP.
- Operator: daftar periksa "Persiapan sekolah" dan konfirmasi saat mengubah peran.

## Pembersihan paket
- Tidak ada lagi data siswa asli, akun contoh, sandi bawaan (`nabil12345`), `.env`, database, log, sesi, `bootstrap.zip`, `Pratinjau.html`, `AGENTS.md`, dan `CLAUDE.md`.
- Gambar dan CSS yang tidak dipakai dihapus; gambar beranda publik dikonversi ke WebP.
