**Versi terbaru** — Ikuti PETUNJUK.md untuk instalasi, demo Bu Ina, pembaruan dan pergantian semester.

# RAPID · Buku kerja rapor

RAPID memakai satu instalasi sekolah. Operator mengatur profil, mata pelajaran, akun, dan tugas mengajar. Guru membuka lembar nilai milik wali sesuai tugasnya. Wali memeriksa leger dan mencetak rapor dari nilai yang sama.

## Menyiapkan alur sekolah

1. Masuk sebagai **Operator Sekolah**. Pada instalasi kosong, buat operator pertama lewat **Pengaturan awal** di halaman masuk. Untuk sekolah lain di server yang sama, lihat `php artisan operator:buat --help`.
2. Buka **Data sekolah** dan periksa nama sekolah, periode, serta kepala sekolah sebelum menyimpan untuk semua akun. Rombel dan nama wali diatur per kelas.
3. Melalui **Kelola akun**, siapkan akun Wali Kelas dan, jika diperlukan, akun Guru Mapel. Satu kelas dipilih berdasarkan wali pemilik rapor dan tingkat. Kelas paralel dapat menggunakan akun wali yang berbeda.
4. Buka **Mata pelajaran**, pilih wali dan tingkat. Siapkan mapel aktif kelas tersebut. Untuk menambah BTA, buka bagian tambah mata pelajaran. Wali dapat mengisi daftar siswa dan menyiapkan tujuan pembelajaran.
5. Pada **Bagi tugas mengajar**, pilih guru dan tekan **Tampilkan tugas**. Centang mapel pada kelas yang diajar, lalu simpan. Contohnya, centang BTA kelas I–II untuk guru pertama dan III–VI untuk guru kedua. Tombol **Pilih semua rombel** memilih mapel bernama sama di seluruh kelas yang tercantum. Periksa centang sebelum menyimpan.
6. Guru masuk melalui pilihan guru pengajar, memilih **Kelas mengajar saya → Isi nilai**, lalu menyimpan. Wali membuka atau memuat ulang **Leger** atau **Cetak rapor** untuk melihat hasil. Jika tugas dicabut, nilai yang telah disimpan tetap ada.
7. Semua perangkat membuka alamat instalasi yang sama, misalnya server sekolah di jaringan lokal. Instalasi terpisah memiliki penyimpanan sendiri.

Menu samping Wali Kelas dikelompokkan menjadi Data kelas, Penilaian, Rekap dan cetak, serta Projek P5. Menu Projek P5 bisa disembunyikan di **Mapel & KKTP** bila sekolah tidak memakainya.

**Pembaruan instalasi lama** — Cadangkan folder database dan pertahankan .env lama. Jalankan php artisan optimize:clear lalu php artisan migrate dan masuk kembali. Akun Guru Kelas otomatis menjadi Wali Kelas tanpa menghapus tugas. Akun yang berbeda tetap terpisah. Wali Kelas memakai Penilaian → Input nilai untuk kelas sendiri dan Kelas mengajar saya di dasbor untuk tugas tambahan.

## Instalasi baru

Butuh PHP 8.4.1 atau lebih baru dengan ekstensi PDO SQLite, mbstring, ZIP, DOM, dan SimpleXML. Folder `vendor` sudah disertakan, jadi Composer tidak wajib.

Windows: klik dua kali `pasang.bat`. Linux/macOS: jalankan `sh pasang.sh`. Skrip ini menyalin `.env.example` menjadi `.env`, membuat kunci aplikasi, membuat database, dan menjalankan migrasi. Cara manual:

```sh
php -r "if (!file_exists('.env')) copy('.env.example', '.env'); if (!file_exists('database/database.sqlite')) touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate --force
php artisan rapor:periksa
php artisan serve
```

Buka alamat yang ditampilkan Artisan. Pada instalasi yang masih kosong, halaman masuk menampilkan **Pengaturan awal** untuk membuat akun **Operator Sekolah** pertama. Setelah itu pendaftaran mandiri ditutup; operator membuat akun guru dan wali kelas dari menu **Operator sekolah**. Untuk menambah sekolah lain pada server yang sama, pengelola server menjalankan `php artisan operator:buat --help`.

Paket ini tidak berisi data siswa, akun, maupun berkas `.env`.

## Memperbarui dari versi sebelumnya (v15)

1. Hentikan server. Salin `.env`, `database/database.sqlite`, dan folder `database/akun` ke tempat aman sebagai cadangan.
2. Ekstrak ZIP ke folder proyek lama dan pilih timpa. ZIP ini tidak memuat `.env` maupun database, jadi data Anda tidak tertimpa.
3. Buka `.env` lama, lalu ubah atau tambahkan baris berikut (lihat `.env.example`): `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, `LOG_LEVEL=warning`, `RAPOR_PENDAFTARAN_TERBUKA=false`.
4. Dari folder yang berisi `artisan`, jalankan:

```sh
php artisan optimize:clear
php artisan migrate --force
php artisan rapor:periksa
php artisan serve
```

Setelah migrasi, **semua akun lama diminta mengganti kata sandi sekali** saat masuk berikutnya (aturan baru: minimal 10 karakter, huruf dan angka). Skema database tiap akun diperbarui otomatis saat akun dibuka.

## Keamanan dan operasional

- **Pendaftaran mandiri tertutup.** Hanya operator sekolah yang membuat akun. Untuk membukanya kembali, set `RAPOR_PENDAFTARAN_TERBUKA=true`.
- **Kata sandi** minimal 10 karakter, memuat huruf dan angka, tidak memuat username. Setiap pengguna bisa mengganti sandinya sendiri lewat tombol **Kata sandi** di bagian atas. Sandi yang dibuat atau diatur ulang operator wajib diganti pemilik akun saat pertama masuk.
- **Penguncian login:** 5 kali gagal untuk satu username dan alamat IP mengunci selama 15 menit. Semua percobaan gagal tercatat.
- **Riwayat perubahan** (siapa, kapan, apa) tampil di bagian bawah halaman **Operator sekolah**: masuk dan keluar, simpan nilai, unggah Excel, ubah dan hapus siswa, kelola akun, ganti sandi. Isi kata sandi tidak pernah dicatat.
- **Cadangan otomatis:** database pusat dan semua akun dicadangkan ke `storage/app/private/cadangan` (14 berkas terakhir) saat ada yang masuk dan cadangan terakhir lebih dari 20 jam. Manual: `php artisan rapor:cadangan`. Salin folder itu secara berkala ke flashdisk atau penyimpanan lain, karena cadangan di komputer yang sama ikut hilang bila komputernya rusak. Untuk memulihkan, hentikan server lalu ekstrak zip cadangan ke folder proyek.
- **Pemeriksaan pengaturan:** `php artisan rapor:periksa` menampilkan pengaturan yang masih lemah.
- **Folder di htdocs (XAMPP):** berkas `.htaccess` mengarahkan semua permintaan ke `public` dan menolak akses ke `.env`, database, dan kode. Cara paling aman tetap menjalankan `php artisan serve` atau mengarahkan web server ke folder `public`.
- **HTTPS:** bila dipakai lewat internet atau jaringan yang tidak sepenuhnya dipercaya, pasang HTTPS dan ubah `APP_URL`. Cookie sesi otomatis ditandai aman pada HTTPS.
- Menu **Buat soal UTS/UAS** bisa dipakai tanpa AI (isi sendiri). Fitur AI aktif bila `ANTHROPIC_API_KEY` diisi di `.env`; yang dikirim hanya mata pelajaran, kelas, TP, dan catatan materi, tanpa data siswa.

## Menggunakan workbook terlampir

Profil di dalam workbook mencatat kelas **II A**, tahun pelajaran **2025/2026**, dan semester **I**. Gunakan periode sesuai data yang dikerjakan. Pada aplikasi ini, semester di Profil sekolah mengatur identitas cetak dan lembar keputusan pada data kelas aktif. Simpan cadangan database akun saat menutup periode sebelum memakai data kelas untuk periode berikutnya.

- Buka **Mapel, KKTP dan bobot** untuk memilih mapel aktif, pilihan seni dan mulok, bobot F/S/AS, batas predikat, nama panggilan, serta tampilan kolom KKTP.
- Buka **Lingkup materi dan TP** untuk menambah atau menyunting teks pada posisi kolomnya. Pilih agama untuk mengisi TP agama.
- Di **Nilai mata pelajaran**, isi hingga 20 kolom formatif, 12 sumatif lingkup materi, dan dua sumatif akhir. Gunakan Tab atau tombol panah untuk berpindah sel. Nilai akhir dan deskripsi langsung diperbarui di layar. Gunakan **Cari siswa** untuk menyaring nama. Pilih penilaian untuk mengisi satu kolom bagi seluruh kelas. Untuk melihat seluruh tabel, pilih **Semua kolom**. Centang **Tampilkan rincian capaian** untuk melihat rincian per komponen dan deskripsi. Klik **Simpan nilai** agar hasilnya dipakai di leger dan rapor.
- Untuk mengambil nilai dari file yang dikirim, siapkan identitas siswa, pilih mapel tujuan di **Unggah nilai Excel**, kemudian buka **Impor langsung dari workbook rapor (.xlsm)**. Pilih lembar sumber dan berkas. Contohnya, pilih **BI** untuk Bahasa Indonesia. Aplikasi membaca satu mapel per unggahan, menyelaraskan LM/TP berdasarkan posisi kolom, dan mencocokkan nama siswa dengan kelas aktif. Nama ambigu atau belum terdaftar muncul dalam catatan hasil. Formulir ini khusus LM/TP dan nilai. Profil, identitas, absensi, dan projek dikelola di lembar masing-masing.
- **Absensi**, **Ekstrakurikuler** dan **Saran guru** memiliki lembar simpan terpisah. Semester II menambahkan **Kenaikan kelas** untuk kelas I–V atau **Kelulusan** untuk kelas VI.
- Buka **Rekap dan cetak** untuk melihat leger, grafik, rapor tengah atau akhir semester, piagam, buku induk, dan surat pindah. Di **Rapor projek**, pilih satu projek, gabungan projek 1 dan 2, atau semua projek yang sudah terisi.

Untuk mengunggah workbook 3 MB melalui PHP lokal, tetapkan `upload_max_filesize=8M` dan `post_max_size=12M` di `php.ini` yang digunakan server, lalu mulai ulang server.
