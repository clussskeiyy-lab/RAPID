<?php
namespace App\Services;

use App\Support\AkunDb;
use Illuminate\Support\Facades\DB;

class Penugasan
{
    public const GURU = ['Wali Kelas', 'Guru Mapel'];

    public static function akunSekolah($operator, array $peran)
    {
        return AkunService::pusat()->table('akun')->where('sekolah_pusat_id', $operator->sekolah_pusat_id)
            ->where('aktif', 1)->whereIn('peran', $peran)->orderBy('nama');
    }

    // Selalu periksa peran, status, dan sekolah kedua akun saat tugas digunakan.
    public static function aktif()
    {
        return AkunService::pusat()->table('tugas_mengajar as t')->join('akun as g', 'g.id', '=', 't.guru_id')
            ->join('akun as w', 'w.id', '=', 't.wali_id')->whereColumn('g.sekolah_pusat_id', 'w.sekolah_pusat_id')
            ->whereNotNull('w.sekolah_pusat_id')->whereIn('g.peran', self::GURU)->where('w.peran', 'Wali Kelas')
            ->where('g.aktif', 1)->where('w.aktif', 1)
            ->select('t.*', 'w.nama as wali', 'g.nama as pengajar');
    }

    /** Rombel dari profil kelas akun wali pada semester aktif, tanpa menebak dari tugas mengajar. */
    public static function rombelWali(int $wali): array
    {
        if (!AkunDb::ada($wali)) return [];
        $db = AkunDb::sambung($wali, 'tinjau');
        $sid = $db->table('sekolah')->orderBy('id')->value('id');
        return $db->table('kelas')->where('sekolah_id', $sid)->whereBetween('tingkat', [1, 6])
            ->orderBy('tingkat')->pluck('rombel', 'tingkat')
            ->map(fn ($kode) => mb_strtoupper(trim((string)$kode)))->all();
    }

    public static function labelKelas(int $tingkat, ?string $rombel): string
    {
        $kode = mb_strtoupper(trim((string)$rombel));
        return $tingkat . ($kode !== '' ? $kode : ' (rombel belum diisi)');
    }

    public static function labelWali(array $rombel): string
    {
        $berkode = array_filter($rombel, fn ($kode) => trim((string)$kode) !== '');
        // Kelas kosong dapat muncul saat pengguna membuka tingkat lain; prioritaskan rombel yang jelas.
        $daftar = $berkode ?: $rombel;
        if (!$daftar) return 'Wali Kelas (rombel belum diatur)';
        return 'Wali Kelas ' . implode(', ', array_map(
            fn ($tingkat, $kode) => self::labelKelas((int)$tingkat, $kode),
            array_keys($daftar), array_values($daftar)
        ));
    }

    public static function katalog($wali)
    {
        if (!AkunDb::ada($wali)) return collect();
        $db = AkunDb::sambung($wali, 'tinjau');
        $sid = $db->table('sekolah')->orderBy('id')->value('id');
        return $db->table('mapel as m')->leftJoin('kelas as k', function ($join) {
            $join->on('k.sekolah_id', '=', 'm.sekolah_id')->on('k.tingkat', '=', 'm.kelas');
        })->where('m.sekolah_id', $sid)->where('m.aktif', 1)->orderBy('m.kelas')->orderBy('m.nama')
            ->get(['m.id', 'm.kelas', 'm.nama', 'k.rombel'])->keyBy('id');
    }

    public static function periode(array $profil): string
    {
        return trim((string)($profil['tahun'] ?? '')).' · '.((int)($profil['semester'] ?? 1) === 2 ? 'Genap' : 'Ganjil');
    }

    public static function arsip(int $sekolah, int $guru, string $periode): void
    {
        $db = AkunService::pusat();
        $daftar = [];
        foreach ($db->table('tugas_mengajar')->where('guru_id',$guru)->get()->groupBy('wali_id') as $wali=>$baris) {
            $katalog = self::katalog($wali);
            foreach ($baris as $t) {
                $m = $katalog->get($t->mapel_id);
                $rekap = [];
                if ($m && (int)$m->kelas === (int)$t->kelas) {
                    self::ringkas($t, true);
                    $rekap = $t->rekap;
                }
                $daftar[] = ['key'=>"$wali/$t->kelas/$t->mapel_id",
                    'label'=>$t->kelas.($m->rombel ?? '').' · '.($m->nama ?? 'Mapel nonaktif'), 'rekap'=>$rekap];
            }
        }
        $db->table('arsip_tugas')->insert(['sekolah_id'=>$sekolah,'guru_id'=>$guru,
            'periode'=>$periode,'daftar'=>json_encode($daftar, JSON_THROW_ON_ERROR),'disimpan'=>now()]);
    }

    private static function ringkas($t, bool $semua = false): void
    {
        $asal = DB::getDefaultConnection();
        try {
            DB::setDefaultConnection('tinjau');
            $m = DB::table('mapel')->where('id',$t->mapel_id)->firstOrFail();
            $q = DB::table('siswa')->where('sekolah_id',$m->sekolah_id)->where('kelas',$t->kelas);
            if (!$semua) $q->where('status_siswa','aktif');
            $siswa = arr($q->orderBy('nama')->get(['id','nama','agama','nis','nisn','status_siswa']));
            $nilai = RekapNilai::muat($siswa, [(array)$m])['hasil'];
            $t->rekap = [];
            $t->dinilai = 0;
            foreach ($siswa as $s) {
                $na = $nilai[$s['id']][$m->id]['na'] ?? null;
                if ($na !== null) $t->dinilai++;
                $t->rekap[] = ['nama'=>$s['nama'],'nis'=>$s['nis'],'nisn'=>$s['nisn'],'status'=>$s['status_siswa'],'na'=>$na];
            }
            $t->jumlah = count($siswa);
            $t->persen = $t->jumlah ? round(100*$t->dinilai/$t->jumlah) : 0;
        } finally {
            DB::setDefaultConnection($asal);
        }
    }

    public static function daftarGuru(int $guru)
    {
        $hasil = collect();
        foreach (self::aktif()->where('t.guru_id', $guru)->orderBy('w.nama')->get()->groupBy('wali_id') as $wali => $tugas) {
            $mapel = self::katalog($wali);
            foreach ($tugas as $t) {
                $m = $mapel->get($t->mapel_id);
                if (!$m || $m->kelas != $t->kelas) continue;
                $t->mapel = $m->nama;
                $t->rombel = $m->rombel;
                self::ringkas($t);
                $hasil->push($t);
            }
        }
        return $hasil->sortBy([['kelas', 'asc'], ['wali', 'asc'], ['mapel', 'asc']]);
    }

    public static function bukaKelas(int $wali, int $kelas)
    {
        abort_unless(AkunDb::ada($wali) && $kelas >= 1 && $kelas <= 6, 404);
        AkunDb::pakai($wali);
        $sid = DB::table('sekolah')->orderBy('id')->value('id');
        abort_unless($sid, 404);
        request()->attributes->set('sekolah_tugas', (int)$sid);
        request()->attributes->set('kelas_tugas', $kelas);
    }
}
