<?php
namespace App\Services;

use App\Support\AkunDb;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Pengelolaan akun di database pusat: pengelompokan per sekolah, peran operator, pembuatan dan penghapusan akun. */
class AkunService
{
    const OPERATOR = 'Operator Sekolah';
    const PERAN = ['Guru Mapel', 'Wali Kelas', 'Kepala Sekolah', 'Operator Sekolah'];

    public static function pusat(): Connection { return DB::connection('pusat'); }

    /** Aturan kata sandi: panjang minimal, huruf dan angka, bukan username, bukan sandi umum. Mengembalikan pesan galat atau null. */
    public static function cekSandi(string $sandi, string $username = ''): ?string
    {
        $min = max(8, (int) config('rapor.sandi_min', 10));
        if (mb_strlen($sandi) < $min) return "Kata sandi minimal $min karakter.";
        if (!preg_match('/\p{L}/u', $sandi) || !preg_match('/\d/', $sandi)) return 'Kata sandi harus memuat huruf dan angka.';
        $s = mb_strtolower($sandi); $u = mb_strtolower(trim($username));
        if (mb_strlen($u) >= 4 && str_contains($s, $u)) return 'Kata sandi tidak boleh memuat username.';
        if (in_array($s, ['1234567890a', 'a1234567890', 'password123', 'password1234', 'qwerty12345', 'admin12345', 'sekolah123', 'sekolah1234', 'rapor12345', 'abcd123456', 'operator123'], true))
            return 'Kata sandi terlalu umum. Pilih yang lebih sulit ditebak.';
        return null;
    }

    public static function kunci($nama): string { return mb_strtoupper(preg_replace('/\s+/', ' ', trim((string)$nama))); }

    /** Id sekolah pusat berdasarkan nama (tanpa beda huruf besar/kecil). Dibuat bila $buat = true. */
    public static function sekolahPusat(string $nama, bool $buat = true): ?int
    {
        $kunci = self::kunci($nama);
        if ($kunci === '') return null;
        $id = self::pusat()->table('sekolah_pusat')->where('kunci', $kunci)->value('id');
        if ($id) return (int)$id;
        if (!$buat) return null;
        return (int)self::pusat()->table('sekolah_pusat')->insertGetId(['nama' => trim($nama), 'kunci' => $kunci, 'created_at' => now()]);
    }

    public static function jumlahAkun(int $spid): int { return self::pusat()->table('akun')->where('sekolah_pusat_id', $spid)->count(); }

    public static function adaOperator(int $spid): bool
    {
        return self::pusat()->table('akun')->where('sekolah_pusat_id', $spid)->where('peran', self::OPERATOR)->exists();
    }

    /** Akun operator yang aktif, atau null. */
    public static function operatorDari(int $id): ?object
    {
        $a = self::pusat()->table('akun')->where('id', $id)->first();
        return ($a && $a->peran === self::OPERATOR && (int)($a->aktif ?? 1) === 1 && $a->sekolah_pusat_id) ? $a : null;
    }

    const KEPSEK = 'Kepala Sekolah';
    /** Peran yang tidak memilih kelas saat masuk (tidak mengajar kelas). */
    const TANPA_KELAS = ['Operator Sekolah', 'Kepala Sekolah'];

    public static function peranAkun(int $id): ?string { return self::pusat()->table('akun')->where('id', $id)->value('peran'); }

    /** Kepala sekolah boleh MELIHAT (hanya baca) data akun di sekolah yang sama. */
    public static function bisaLihat(int $kepsekId, int $targetId): bool
    {
        $k = self::pusat()->table('akun')->where('id', $kepsekId)->where('peran', self::KEPSEK)->where('aktif', 1)->first();
        if (!$k || !$k->sekolah_pusat_id) return false;
        return self::pusat()->table('akun')->where('id', $targetId)->where('sekolah_pusat_id', $k->sekolah_pusat_id)
            ->whereNotIn('peran', self::TANPA_KELAS)->exists();
    }

    /** Operator hanya boleh mengelola akun di sekolah yang sama. */
    public static function bisaKelola(int $operatorId, int $targetId): bool
    {
        $op = self::operatorDari($operatorId);
        if (!$op) return false;
        return self::pusat()->table('akun')->where('id', $targetId)->where('sekolah_pusat_id', $op->sekolah_pusat_id)->exists();
    }

    /**
     * Membuat akun beserta database sendiri. Profil sekolah disalin dari akun $salinDari (bila ada), selain itu hanya nama sekolah.
     * @param array $d nama, username, password, peran, nama_sekolah
     */
    public static function buat(array $d, int $spid, ?int $salinDari = null): int
    {
        $profil = null;
        if ($salinDari && AkunDb::ada($salinDari)) {
            $profil = (array)AkunDb::sambung($salinDari, 'tinjau')->table('sekolah')->orderBy('id')->first();
            unset($profil['id']);
        }
        $profil = $profil ?: ['nama' => trim($d['nama_sekolah']), 'tahun' => '2026/2027', 'semester' => 1, 'bobot_f' => 1, 'bobot_s' => 1, 'bobot_as' => 1, 'pakai_predikat' => 1];
        $id = (int)self::pusat()->table('akun')->insertGetId([
            'nama' => trim($d['nama']), 'peran' => in_array($d['peran'] ?? '', self::PERAN) ? $d['peran'] : 'Wali Kelas',
            'username' => mb_strtolower(trim($d['username'])), 'password' => Hash::make($d['password']),
            'sekolah_id' => 1, 'sekolah_pusat_id' => $spid, 'aktif' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        AkunDb::sambung($id, 'tinjau')->table('sekolah')->insert(['id' => 1] + $profil);
        return $id;
    }

    /** Menghapus akun dan seluruh database miliknya. */
    public static function hapus(int $id): void
    {
        self::pusat()->transaction(function () use ($id) {
            self::pusat()->table('tugas_mengajar')->where('guru_id', $id)->orWhere('wali_id', $id)->delete();
            foreach (['periode_akun'=>'akun_id','arsip_tugas'=>'guru_id'] as $table=>$key) {
                self::pusat()->table($table)->where($key,$id)->delete();
            }
            self::pusat()->table('akun')->where('id', $id)->delete();
        });
        $f = AkunDb::path($id);
        DB::purge('tinjau');
        if (is_file($f)) @unlink($f);
        foreach (glob(database_path("akun/akun-$id-*.sqlite")) ?: [] as $file) @unlink($file);
    }

    /** Ringkasan isi database akun: jumlah siswa per kelas. */
    public static function ringkasan(int $id): array
    {
        if (!AkunDb::ada($id)) return [];
        return AkunDb::sambung($id, 'tinjau')->table('siswa')->where('status_siswa','aktif')->selectRaw('kelas, count(*) as n')->groupBy('kelas')->orderBy('kelas')->pluck('n', 'kelas')->all();
    }
}
