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
