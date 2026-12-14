<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\NilaiController;
use App\Http\Controllers\CatatanController;
use App\Http\Controllers\RaporController;
use App\Http\Controllers\GerbangController;
use App\Http\Controllers\MapelController;
use App\Http\Controllers\SoalController;
use App\Http\Controllers\ProjekController;
use App\Http\Controllers\IndukController;
use App\Http\Controllers\UnggahNilaiController;
use App\Http\Middleware\PilihSekolah;
use App\Http\Middleware\HanyaOperator;
use App\Http\Middleware\BatasPeran;
use App\Http\Controllers\PantauController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\PenugasanController;
use App\Http\Middleware\MapelOperator;
use App\Http\Middleware\CatatAudit;
use App\Http\Controllers\SandiController;

Route::get('/masuk', [GerbangController::class, 'index']);
Route::post('/masuk', [GerbangController::class, 'mulai'])->middleware('throttle:10,1');
Route::post('/keluar', [GerbangController::class, 'keluar']);

Route::middleware([PilihSekolah::class, BatasPeran::class, CatatAudit::class])->group(function () {
    Route::get('/kurikulum', [\App\Http\Controllers\KurikulumController::class,'index']);
    Route::get('/kurikulum/tugas/{id}', [\App\Http\Controllers\KurikulumController::class,'detail'])->whereNumber('id');
    Route::post('/kurikulum/tugas/{id}', [\App\Http\Controllers\KurikulumController::class,'simpan'])->whereNumber('id');
    Route::get('/kurikulum/sekolah', [\App\Http\Controllers\KurikulumController::class,'sekolah']);
    Route::post('/kurikulum/sekolah', [\App\Http\Controllers\KurikulumController::class,'simpanSekolah']);
    Route::get('/finalisasi', [\App\Http\Controllers\AlurController::class,'index']);
    Route::post('/finalisasi', [\App\Http\Controllers\AlurController::class,'simpan']);
    Route::get('/sandi', [SandiController::class, 'index']);
    Route::post('/sandi', [SandiController::class, 'simpan'])->middleware('throttle:10,1');
    Route::post('/kelas', [GerbangController::class, 'ganti']);
    Route::get('/', [HomeController::class, 'index']);
    Route::get('/profil', [HomeController::class, 'profil']);
    Route::post('/profil', [HomeController::class, 'simpanProfil']);
    Route::post('/profil/media', [HomeController::class, 'simpanMedia'])->middleware(HanyaOperator::class);

    Route::get('/siswa/templat', [\App\Http\Controllers\ImporSiswaController::class, 'templat']);
    Route::post('/siswa/impor', [\App\Http\Controllers\ImporSiswaController::class, 'tinjau']);
    Route::post('/siswa/impor/simpan', [\App\Http\Controllers\ImporSiswaController::class, 'simpan']);
    Route::get('/siswa/arsip', [RaporController::class, 'arsip']);
    Route::get('/siswa', [SiswaController::class, 'index']);
    Route::post('/siswa', [SiswaController::class, 'store']);
    Route::get('/siswa/{id}/edit', [SiswaController::class, 'edit']);
    Route::post('/siswa/{id}', [SiswaController::class, 'update']);
    Route::post('/siswa/{id}/hapus', [SiswaController::class, 'destroy']);

    Route::get('/nilai/materi', [\App\Http\Controllers\MateriController::class, 'index']);
    Route::post('/nilai/materi', [\App\Http\Controllers\MateriController::class, 'simpan']);
    Route::get('/nilai', [NilaiController::class, 'index']);
    Route::post('/nilai/tp', [NilaiController::class, 'tambahTp']);
    Route::post('/nilai/tp/{id}/hapus', [NilaiController::class, 'hapusTp']);
    Route::post('/nilai/simpan', [NilaiController::class, 'simpan']);

    Route::get('/catatan', [CatatanController::class, 'index']);
    Route::post('/catatan', [CatatanController::class, 'simpan']);

    Route::get('/nilai/unggah', [UnggahNilaiController::class, 'index']);
    Route::get('/nilai/templat', [UnggahNilaiController::class, 'templat']);
    Route::post('/nilai/unggah', [UnggahNilaiController::class, 'unggah'])->middleware('throttle:20,1');

    Route::post('/mengajar/{id}/serah', [\App\Http\Controllers\SerahNilaiController::class,'simpan'])->whereNumber('id');
    Route::match(['get','post'], '/mengajar/{id}', [PenugasanController::class, 'lembar'])->whereNumber('id');
    Route::middleware(HanyaOperator::class)->group(function () {
        Route::get('/operator/riwayat-nilai', [\App\Http\Controllers\RiwayatNilaiController::class,'index']);
        Route::get('/operator/cadangan', [\App\Http\Controllers\CadanganController::class,'index']);
        Route::post('/operator/cadangan', [\App\Http\Controllers\CadanganController::class,'buat']);
        Route::get('/operator/cadangan/{file}', [\App\Http\Controllers\CadanganController::class,'unduh']);
        Route::get('/operator/master-siswa', [\App\Http\Controllers\BukuSekolahController::class,'index']);
        Route::get('/operator/siklus', [\App\Http\Controllers\SiklusController::class,'index']);
        Route::post('/operator/siklus', [\App\Http\Controllers\SiklusController::class,'lanjut']);
        Route::post('/operator/siklus/lulus', [\App\Http\Controllers\SiklusController::class,'lulus']);
        Route::get('/operator/tugas', [PenugasanController::class, 'index']);
        Route::post('/operator/tugas', [PenugasanController::class, 'simpan']);
        Route::post('/operator/mapel', [PenugasanController::class, 'siapkan']);
        Route::prefix('/operator/mapel/{wali}/{kelas}')->where(['wali'=>'[0-9]+', 'kelas'=>'[1-6]'])->middleware(MapelOperator::class)->group(function () {
            Route::get('/', [MapelController::class, 'index']);
            Route::post('/', [MapelController::class, 'tambah']);
            Route::post('/simpan', [MapelController::class, 'simpan']);
            Route::post('/{id}/hapus', [MapelController::class, 'hapus'])->whereNumber('id');
        });
        Route::get('/operator/arsip-siswa', [RaporController::class, 'arsipOperator']);
        Route::get('/operator/arsip-siswa/cetak', [RaporController::class, 'previewOperator']);
        Route::get('/operator', [OperatorController::class, 'index']);
        Route::post('/operator/akun', [OperatorController::class, 'simpan']);
        Route::post('/operator/akun/{id}', [OperatorController::class, 'ubah'])->whereNumber('id');
        Route::post('/operator/akun/{id}/hapus', [OperatorController::class, 'hapus'])->whereNumber('id');
        Route::post('/operator/kelola/{id}', [OperatorController::class, 'kelola'])->whereNumber('id');
    });
    Route::post('/kelola/selesai', [OperatorController::class, 'selesai']);
    Route::post('/pantau/lihat/{id}/{kelas}', [PantauController::class, 'lihat'])->whereNumber(['id', 'kelas']);

    Route::get('/mapel', [MapelController::class, 'index']);
    Route::post('/mapel', [MapelController::class, 'tambah']);
    Route::post('/mapel/simpan', [MapelController::class, 'simpan']);
    Route::post('/mapel/{id}/hapus', [MapelController::class, 'hapus']);

    Route::get('/leger', [RaporController::class, 'leger']);
    Route::get('/rapor/semua', [RaporController::class, 'semua']);
    Route::get('/rapor', [RaporController::class, 'index']);
    Route::get('/rapor/pilihan', [RaporController::class, 'preview']);
    Route::get('/rapor/{id}', [RaporController::class, 'show'])->whereNumber('id');
    Route::get('/sertifikat', [RaporController::class, 'sertifikat']);
    Route::get('/sertifikat/{id}', [RaporController::class, 'sertifikat']);
    Route::get('/grafik', [RaporController::class, 'grafik']);

    Route::get('/projek', [ProjekController::class, 'index']);
    Route::post('/projek/{no}', [ProjekController::class, 'simpan'])->whereNumber('no');
    Route::get('/projek/nilai', [ProjekController::class, 'nilai']);
    Route::post('/projek/{no}/nilai', [ProjekController::class, 'simpanNilai'])->whereNumber('no');
    Route::get('/rapor-projek', [ProjekController::class, 'rapor']);
    Route::get('/rapor-projek/{id}', [ProjekController::class, 'rapor']);

    Route::get('/buku-induk', [IndukController::class, 'index']);
    Route::get('/buku-induk/cetak', [IndukController::class, 'cetak']);
    Route::get('/buku-induk/{id}', [IndukController::class, 'edit'])->whereNumber('id');
    Route::post('/buku-induk/{id}', [IndukController::class, 'simpan'])->whereNumber('id');
    Route::get('/buku-induk/{id}/cetak', [IndukController::class, 'cetak'])->whereNumber('id');
    Route::get('/pindah/{id}', [IndukController::class, 'pindah'])->whereNumber('id');

    Route::get('/soal', [SoalController::class, 'index']);
    // URL editor/unduh yang dibuka langsung dengan GET tidak boleh menjalankan POST.
    Route::get('/soal/buat', fn () => redirect('/soal'));
    Route::get('/soal/unduh', fn () => redirect('/soal'));
    Route::post('/soal/buat', [SoalController::class, 'buat'])->middleware('throttle:6,1');
    Route::post('/soal/unduh', [SoalController::class, 'unduh'])->middleware('throttle:20,1');
});
