# RAPID • Menu rapor dan impor siswa

## Membuka versi ini

- Baru di Windows, gunakan PHP 8.4.1 atau lebih baru dengan pdo_sqlite, zip, mbstring, simplexml dan ekstensi di PETUNJUK.md. Ekstrak ZIP lengkap ke folder baru. Jalankan MULAI.bat atau php mulai.php, lalu buka http://127.0.0.1:8000. Buat operator pertama.
- Sudah memakai RAPID_Final_Rapi, hentikan server dan cadangkan seluruh folder lama. Ekstrak isi Patch_RAPID_Excel.zip langsung ke folder yang berisi artisan. Izinkan penggantian kode. Patch tidak memuat .env, data akun atau database sekolah. Pertahankan perubahan lokal bila ada. Jalankan php mulai.php dan tekan Ctrl+F5.
- DEMO_INA.bat hanya untuk salinan kosong terpisah. Masuk sebagai contoh.wali1a untuk mencoba menu kelas. Gunakan sandi acak di terminal.

## Menu kelas

Menu akun di kanan atas membuka pilihan kelas, sekolah, semester, kata sandi, tema dan keluar. Tekan Esc atau tombol silang untuk menutup. Semester dikelola melalui profil sekolah operator. Pergantian semester memengaruhi penugasan, lihat PETUNJUK.md.

Beranda wali kelas memuat persiapan, mapel aktif, kegiatan siswa, rekap dan cetak serta P5. Guru Mapel tetap memakai daftar tugas operator. Peran kepala sekolah tetap hanya dapat melihat. Wali yang merangkap pengajar tetap memiliki Tugas mengajar. Fitur unggah nilai, soal, leger dan grafik tetap tersedia.

Di Mapel & bobot, buka Seni dan muatan lokal untuk menambahkan pilihan Excel yang belum ada. Gunakan nama sesuai pelajaran sekolah. TP agama dan nilai agama menggunakan pilihan agama di dalam halaman. Keputusan kenaikan atau kelulusan muncul pada semester genap. Aktifkan projek di pengaturan mapel bila P5 disembunyikan. Catatan proses bisa disimpan terpisah dari nilai projek.

## Impor siswa

1. Periksa wali dan kelas tujuan di Menu akun. Buka Identitas siswa lalu Impor siswa dari Excel.
2. Pilih workbook .xlsm / .xlsx dengan lembar IDENTITAS SISWA (judul baris 8, data mulai baris 9, kolom B–V) atau templat kosong dari tombol Unduh templat. Templat juga tersedia di public/Templat_Siswa_RAPID.xlsx. Makro tidak dijalankan. File Excel asli dan isi daftar siswa tidak disertakan.
3. Pada templat, isi mulai baris 2. Nama, jk (L/P), serta salah satu dari nis atau nisn wajib diisi. NISN harus 10 angka. Simpan nomor sebagai teks. Tanggal lahir bisa berupa tanggal Excel atau YYYY-MM-DD. Kolom gabungan pada Excel lama bisa memakai Kota, DD/MM/YYYY. Periksa data yang tidak terbagi otomatis.
4. Klik Periksa data. Duplikat NIS atau NISN diperiksa di berkas wali periode aktif dan dalam unggahan. Baris bermasalah dilewati. Jika kelas salah, batalkan. Data tidak disimpan sampai tombol Simpan diklik. Pratinjau berlaku 20 menit, satu unggahan terakhir per sesi. Maksimal 500 siswa dan 12 MB. Jika memakai server lain, sesuaikan upload_max_filesize dan post_max_size.
5. Periksa jumlah dan buka Ubah untuk meninjau identitas lengkap. Impor hanya menambah siswa. Unggah nilai Excel tetap terpisah.

## Cetak

Gunakan pratinjau browser, skala 100%, matikan header/footer browser, aktifkan latar grafis khusus piagam. Rapor akhir, pindah dan projek memakai A4 tegak. Leger dan grafik memakai A4 mendatar. Rapor tengah semester memakai Legal tegak, piagam Legal mendatar. Sampul buku induk memakai Legal, isi A4. Gunakan simpan PDF dahulu untuk dokumen campuran. Jika printer hanya mendukung satu ukuran, cetak per rentang halaman sesuai ukuran. Jumlah halaman dapat berubah menurut panjang deskripsi dan printer. Kolom KKTP dapat diatur dari Mapel & bobot.

## Pengujian di salinan lokal

Jalankan php artisan view:cache lalu php artisan test --filter=PenugasanGuruTest dan php artisan view:clear. Tes memakai data sementara. Periksa satu cetakan setiap jenis sebelum mencetak satu kelas.
