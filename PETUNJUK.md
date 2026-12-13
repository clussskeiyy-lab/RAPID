# RAPID • Panduan Windows

Gunakan satu folder untuk sekolah dan folder kosong terpisah untuk demo. Ekstrak seluruh ZIP ke folder seperti C:\RAPID, di luar htdocs. Buka terminal di folder yang memuat artisan. Jangan mengarahkan Apache ke akar proyek. Server lokal hanya untuk pengembangan.

## Mulai

1. Cek dengan `php -v` dan `php --ini`. Vendor dalam ZIP membutuhkan PHP minimal 8.4.1. Aktifkan pdo_sqlite, mbstring, fileinfo dan zip di php.ini bila diminta. SQLite tidak memerlukan MySQL.
2. Pilih satu cara. Klik dua kali MULAI.bat atau ketik `php mulai.php`. Skrip membuat .env dan kunci hanya pada instalasi baru, membuat SQLite sebelum migrasi dan menghentikan proses saat terjadi kesalahan.
3. Buka http://127.0.0.1:8000 lalu pilih Masuk dan buat Operator Sekolah pertama. Biarkan terminal terbuka. Tekan Ctrl+C untuk berhenti.
4. Jika PHP XAMPP terlalu lama, jalankan dari PowerShell dengan PHP yang sesuai, misalnya `& 'C:\php84\php.exe' mulai.php`.

## Demo opsional

Pada ekstraksi terpisah yang belum punya akun, jalankan DEMO_INA.bat atau `php mulai.php demo` sekali. Catat sandi acak yang ditampilkan di terminal. Pada penggunaan berikutnya cukup jalankan MULAI.bat. Matikan server sebelumnya sebelum memakai port yang sama.

- contoh.operator mengatur akun dan tugas di SD Demo RAPID.
- contoh.ina mengajar IPA di 1A–3C dan Biologi di 5A–6C. Ada 15 rombel, dua mapel dan 60 siswa contoh. Kelas 4 tidak tampil.
- contoh.wali1a mengelola 1A dan mengajar Biologi di 4A. Satu akun menjalankan kedua fungsi. Akun wali lain mengikuti pola contoh.wali2b, contoh.wali6c.
- contoh.kepsek memantau data. Semua akun demo menggunakan sandi yang dicetak saat pembuatan. Gunakan hanya secara lokal.
- Uji dengan menyimpan nilai Bu Ina di 1A. Masuk sebagai contoh.wali1a dan periksa Leger. Coba menugaskan IPA 1A kepada guru lain. Operator perlu mencabut tugas Bu Ina dahulu. URL tugas lama lalu ditolak dan nilai tetap tersimpan.

## Pengaturan sekolah

1. Operator mengisi tahun dan semester sebelum membuat rombel. Buat akun wali untuk masing-masing kelas paralel. Satu akun wali memiliki satu rombel per tingkat. Misalnya 1A dan 1B memakai dua wali berbeda. Rombel diidentifikasi oleh akun wali dan tingkat. Hindari mengganti nama rombel setelah kelas dipakai.
2. Di Bagi tugas mengajar, pilih wali, tingkat dan huruf rombel. Siapkan mata pelajaran aktif. Tambahkan IPA atau Biologi bila diperlukan. Wali mengisi siswa dan tujuan pembelajaran.
3. Cari nama atau NIP, klik Tampilkan tugas. Pilih IPA, rentang 1 sampai 3, lalu Pilih semua rombel. Ulangi untuk Biologi 5 sampai 6. Periksa jumlah dan simpan. Pemilihan serentak hanya mencakup mapel yang tersedia dengan nama yang sama. Guru yang juga wali cukup memakai akun Wali Kelas.
4. Filter guru mengikuti tugas aktif. Rekap menghitung siswa yang memiliki nilai akhir, termasuk jika baru sebagian komponen terisi. Nilai tercatat di berkas wali. Mencabut akses tidak menghapus nilai.
5. Sebelum mengubah periode, keluarkan semua pengguna, tutup tab lama dan cadangkan seluruh instalasi. Pergantian periode berlaku untuk seluruh sekolah. RAPID membuat berkas SQLite terpisah per akun dan periode. Semester baru menyalin rombel, mapel, TP, struktur projek dan siswa tanpa nilai, absensi atau catatan semester. Tahun baru dimulai tanpa siswa. Periksa kembali rombel, data induk, TP dan projek. Perubahan ejaan tahun juga dianggap periode baru.
6. Penugasan lama diarsipkan. Pilih guru, buka Riwayat dan salin penugasan, tambahkan pilihan yang cocok, periksa dan simpan. Riwayat mencatat penugasan, bukan nilai. Untuk membuka data semester lama, operator perlu mengaktifkan kembali tahun dan semester yang sama bagi sekolah. Tugas harus dipilih kembali. Salinan memakai identitas wali, tingkat, dan ID mapel. Periksa lagi bila wali atau nama mapel berubah.

## Memperbarui versi lama

Hentikan server dan simpan salinan utuh proyek lama. Ekstrak ZIP ke folder baru. Salin .env asli, database/database.sqlite, seluruh database/akun serta berkas unggahan yang dipakai. Jangan menimpa database/migrations. Pertahankan APP_KEY asli. Jalankan MULAI.bat. Coba di salinan sebelum menggunakan data asli.

Jika .env memakai DB_DATABASE khusus, cek bahwa jalur mengarah ke salinan database yang benar. Jalankan berurutan `php artisan config:clear`, `php artisan migrate --force`, `php artisan view:clear`, `php artisan route:clear`, lalu `php artisan serve`. Jangan menjalankan migrate:fresh atau membuat ulang kunci pada data lama.

## Pemeriksaan lokal

Setelah instalasi, jalankan `php artisan view:cache` lalu `php artisan test --filter=PenugasanGuruTest` di salinan pengujian. Jalankan `php artisan view:clear` setelahnya. Pengujian memakai database sementara. Struktur mengikuti penyimpanan SQLite per akun RAPID, dengan tabel pusat periode_akun dan arsip_tugas. EERD konseptual tidak diterjemahkan satu tabel per entitas.
