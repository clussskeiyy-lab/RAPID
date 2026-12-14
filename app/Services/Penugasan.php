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
        $rekap = self::daftarGuru($guru)->keyBy(fn($t)=>$t->wali_id.'/'.$t->kelas.'/'.$t->mapel_id);
        foreach ($db->table('tugas_mengajar')->where('guru_id',$guru)->get()->groupBy('wali_id') as $wali=>$baris) {
            $katalog = self::katalog($wali);
            foreach ($baris as $t) {
                $m = $katalog->get($t->mapel_id);
                $key = "$wali/$t->kelas/$t->mapel_id";
                $daftar[] = ['key'=>$key, 'label'=>$t->kelas.($m->rombel ?? '').' · '.($m->nama ?? 'Mapel nonaktif'),
                    'rekap'=>$rekap->get($key)->rekap ?? null];
            }
        }
        $db->table('arsip_tugas')->insert(['sekolah_id'=>$sekolah,'guru_id'=>$guru,
            'periode'=>$periode,'daftar'=>json_encode($daftar, JSON_THROW_ON_ERROR),'disimpan'=>now()]);
    }

    private static function ringkas($t): void
    {
        $asal = DB::getDefaultConnection();
        try {
            DB::setDefaultConnection('tinjau');
            $m = DB::table('mapel')->where('id',$t->mapel_id)->firstOrFail();
            $siswa = arr(DB::table('siswa')->where('sekolah_id',$m->sekolah_id)
                ->where('kelas',$t->kelas)->whereIn('status_siswa',['aktif','lulus'])->orderBy('nama')->get(['id','nama','agama','status_siswa']));
            $nilai = RekapNilai::muat($siswa, [(array)$m])['hasil'];
            $t->rekap = [];
            $t->dinilai = 0;
            $t->jumlah_aktif = 0; $t->dinilai_aktif = 0;
            foreach ($siswa as $s) {
                $na = $nilai[$s['id']][$m->id]['na'] ?? null;
                if ($na !== null) $t->dinilai++;
                if ($s['status_siswa'] === 'aktif') { $t->jumlah_aktif++; if ($na !== null) $t->dinilai_aktif++; }
                $t->rekap[] = ['nama'=>$s['nama'],'na'=>$na];
            }
            $t->jumlah = count($siswa);
            $t->persen = $t->jumlah ? round(100*$t->dinilai/$t->jumlah) : 0;
        } finally {
            DB::setDefaultConnection($asal);
        }
    }

    /** Penugasan mapel aktif pada rombel tertentu, termasuk penugasan wali yang merangkap. */
    public static function untukKelas(int $wali, int $kelas, string $periode)
    {
        $katalog = self::katalog($wali);
        $hasil = self::aktif()->where('t.wali_id',$wali)->where('t.kelas',$kelas)->get()
            ->filter(fn($t) => $katalog->has($t->mapel_id) && (int)$katalog[$t->mapel_id]->kelas === $kelas);
        foreach ($hasil as $t) {
            $t->mapel = $katalog[$t->mapel_id]->nama;
            $t->diserahkan = AkunService::pusat()->table('penyerahan_mapel')->where('tugas_id',$t->id)->where('periode',$periode)->exists();
            self::ringkas($t);
        }
        return $hasil;
    }

    public static function kunciMapel(int $wali, int $kelas, ?int $mapel = null): void
    {
        $tugas = self::aktif()->where('t.wali_id',$wali)->where('t.kelas',$kelas);
        if ($mapel !== null) $tugas->where('t.mapel_id',$mapel);
        $ids = $tugas->pluck('t.id');
        abort_if(AkunService::pusat()->table('penyerahan_mapel')->whereIn('tugas_id',$ids)->where('periode',self::periode(sekolah()))->exists(),423,'Nilai mapel telah diserahkan. Kembalikan nilai melalui Finalisasi terlebih dahulu.');
    }

    /** Katalog penugasan aktif milik guru; tidak membaca nilai siswa. */
    public static function katalogGuru(int $guru)
    {
        $hasil = collect();
        foreach (self::aktif()->where('t.guru_id', $guru)->get()->groupBy('wali_id') as $wali => $tugas) {
            $katalog = self::katalog($wali);
            foreach ($tugas as $t) {
                $m = $katalog->get($t->mapel_id);
                if (!$m || (int)$m->kelas !== (int)$t->kelas) continue;
                $t->mapel = $m->nama;
                $t->rombel = $m->rombel;
                $hasil->push($t);
            }
        }
        return $hasil;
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
                $t->diserahkan = AkunService::pusat()->table('penyerahan_mapel')->where('tugas_id',$t->id)->where('periode',self::periode(sekolah()))->exists();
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
