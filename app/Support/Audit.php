<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Catatan riwayat perubahan (siapa, kapan, apa) di database pusat. Tidak pernah menyimpan isi kata sandi. */
class Audit
{
    /** Peta alamat -> nama kegiatan. Alamat yang tidak ada di sini tidak dicatat (mis. ganti kelas). Akun dicatat langsung oleh OperatorController. */
    private const PETA = [
        ['#^nilai/simpan$#', 'Simpan nilai'],
        ['#^mengajar/\d+$#', 'Guru menyimpan nilai'],
        ['#^nilai/unggah$#', 'Unggah nilai dari Excel'],
        ['#^nilai/tp$#', 'Tambah tujuan pembelajaran'],
        ['#^nilai/tp/\d+/hapus$#', 'Hapus tujuan pembelajaran'],
        ['#^nilai/materi$#', 'Simpan lingkup materi dan TP'],
        ['#^catatan$#', 'Simpan catatan kelas'],
        ['#^siswa$#', 'Tambah siswa'],
        ['#^siswa/\d+$#', 'Ubah data siswa'],
        ['#^siswa/\d+/hapus$#', 'Hapus siswa'],
        ['#^profil$#', 'Ubah profil sekolah'],
        ['#^profil/media$#', 'Ubah logo dan tanda tangan sekolah'],
        ['#^mapel$#', 'Tambah mata pelajaran'],
        ['#^mapel/simpan$#', 'Simpan pengaturan mapel'],
        ['#^mapel/\d+/hapus$#', 'Hapus mata pelajaran'],
        ['#^operator/mapel(/.*)?$#', 'Atur mata pelajaran (operator)'],
        ['#^operator/tugas$#', 'Simpan pembagian tugas mengajar'],
        ['#^projek/\d+$#', 'Simpan skenario projek'],
        ['#^projek/\d+/nilai$#', 'Simpan nilai projek'],
        ['#^buku-induk/\d+$#', 'Ubah buku induk'],
        ['#^soal/(buat|unduh)$#', 'Buat atau unduh soal'],
    ];

    public static function label(string $path): ?string
    {
        $path = trim($path, '/');
        foreach (self::PETA as [$pola, $nama]) if (preg_match($pola, $path)) return $nama;
        return null;
    }

    public static function catat(string $aksi, string $rincian = '', ?int $akunId = null): void
    {
        try {
            $akunId = $akunId ?: ((int) session('akun_id') ?: null);
            $pusat = DB::connection('pusat');
            $a = $akunId ? $pusat->table('akun')->where('id', $akunId)->first(['id', 'nama', 'peran', 'sekolah_pusat_id']) : null;
            $pusat->table('log_audit')->insert([
                'akun_id' => $a->id ?? null,
                'nama' => $a->nama ?? null,
                'peran' => $a->peran ?? null,
                'sekolah_pusat_id' => $a->sekolah_pusat_id ?? null,
                'aksi' => mb_substr($aksi, 0, 120),
                'rincian' => mb_substr($rincian, 0, 500),
                'ip' => request()->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Pencatatan tidak boleh menggagalkan pekerjaan pengguna.
        }
    }
}
