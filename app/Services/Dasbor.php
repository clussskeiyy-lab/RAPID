<?php
namespace App\Services;

use App\Support\AkunDb;
use Illuminate\Support\Facades\DB;

/** Data ringkasan untuk dashboard tiap peran. */
class Dasbor
{
    /** Ringkasan satu kelas pada database yang sedang aktif (sid() dan kls()). */
    public static function kelas(): array
    {
        $rekap = rekapKelas(false,true); $mapel = $rekap['mapel']; $rows = $rekap['rows'];
        $siswa = []; foreach (arr(DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls())->where('status_siswa','aktif')->get()) as $s) $siswa[$s['id']] = $s;
        $n = count($rows); $jm = count($mapel);

        $terisi = 0; $jumlahRata = 0; $nRata = 0; $perhatian = []; $lengkap = 0; $catatan = 0; $keputusan = 0;
        foreach ($rows as $r) {
            $s = $siswa[$r['id']] ?? [];
            $bawah = 0; $ada = 0;
            foreach ($mapel as $i => $m) {
                $v = $r['na'][$i] ?? null;
                if ($v === null) continue;
                $ada++; $terisi++;
                if ($v < (int)$m['kktp']) $bawah++;
            }
            if ($r['rata'] !== null) { $jumlahRata += $r['rata']; $nRata++; }
            if ($jm && $ada === $jm) $lengkap++;
            if (trim((string)($s['catatan'] ?? '')) !== '') $catatan++;
            if (in_array($s['naik'] ?? '', ['Ya', 'Tidak'])) $keputusan++;
            $alasan = [];
            if ($bawah) $alasan[] = $bawah . ' mapel di bawah KKTP';
            if ((int)($s['alpa'] ?? 0) >= 3) $alasan[] = 'alpa ' . (int)$s['alpa'] . ' hari';
            if ($alasan) $perhatian[] = ['id' => $r['id'], 'nama' => $r['nama'], 'alasan' => implode(', ', $alasan), 'skor' => $bawah * 10 + (int)($s['alpa'] ?? 0)];
        }
        usort($perhatian, fn($a, $b) => $b['skor'] <=> $a['skor'] ?: strcmp($a['nama'], $b['nama']));

        $perMapel = [];
        foreach ($mapel as $i => $m) {
            $v = array_filter(array_map(fn($r) => $r['na'][$i] ?? null, $rows), fn($x) => $x !== null);
            $tpF = DB::table('tp')->where('mapel_id', $m['id'])->where('jenis', 'F')->count();
            $tpS = DB::table('tp')->where('mapel_id', $m['id'])->where('jenis', 'S')->count();
            $perMapel[] = ['id' => $m['id'], 'nama' => $m['nama'], 'kktp' => (int)$m['kktp'], 'tpF' => $tpF, 'tpS' => $tpS, 'dinilai' => count($v),
                'rata' => $v ? array_sum($v) / count($v) : null, 'bawah' => count(array_filter($v, fn($x) => $x < (int)$m['kktp']))];
        }
        $top = array_values(array_filter($rows, fn($r) => $r['rank'] && $r['rank'] <= 3));
        usort($top, fn($a, $b) => $a['rank'] <=> $b['rank'] ?: strcmp($a['nama'], $b['nama']));
        $abs = ['sakit' => 0, 'izin' => 0, 'alpa' => 0];
        foreach ($siswa as $s) foreach ($abs as $k => $_) $abs[$k] += (int)($s[$k] ?? 0);

        return ['siswa' => $n, 'mapel' => $jm, 'rata' => $nRata ? $jumlahRata / $nRata : null,
            'progres' => ($n * $jm) ? round($terisi * 100 / ($n * $jm)) : 0, 'perhatian' => $perhatian, 'perMapel' => $perMapel,
            'lengkap' => $lengkap, 'catatan' => $catatan, 'keputusan' => $keputusan, 'top' => $top, 'absen' => $abs,
            'tp' => array_sum(array_map(fn($p) => $p['tpF'] + $p['tpS'], $perMapel))];
    }

    /** Dashboard kepala sekolah: ringkasan semua kelas dari semua akun guru/wali di sekolah yang sama. */
    public static function kepsek(): array
    {
        $kepsek = (int)session('akun_id');
        $spid = AkunService::pusat()->table('akun')->where('id', $kepsek)->value('sekolah_pusat_id');
        $akun = $spid ? AkunService::pusat()->table('akun')->where('sekolah_pusat_id', $spid)->whereNotIn('peran', AkunService::TANPA_KELAS)->where('aktif', 1)->orderBy('nama')->get()->map(fn($a) => (array)$a)->all() : [];
        $simpan = ['sekolah_id' => session('sekolah_id'), 'kelas' => session('kelas')];
        $baris = [];
        foreach ($akun as $a) {
            foreach (AkunService::ringkasan((int)$a['id']) as $tingkat => $n) {
                AkunDb::pakai((int)$a['id']);
                $sid = (int)(DB::table('sekolah')->orderBy('id')->value('id') ?: 1);
                session(['sekolah_id' => $sid, 'kelas' => (int)$tingkat]);
                $k = self::kelas();
                $guru = DB::table('kelas')->where('sekolah_id', $sid)->where('tingkat', $tingkat)->value('guru');
                $baris[] = ['akun_id' => (int)$a['id'], 'akun' => $a['nama'], 'peran' => $a['peran'], 'guru' => $guru, 'kelas' => (int)$tingkat, 'siswa' => $k['siswa'],
                    'rata' => $k['rata'], 'progres' => $k['progres'], 'perhatian' => count($k['perhatian']), 'lengkap' => $k['lengkap']];
            }
        }
        AkunDb::pakai($kepsek);   // kembali ke database kepala sekolah
        session($simpan);
        usort($baris, fn($a, $b) => $a['kelas'] <=> $b['kelas'] ?: strcmp($a['akun'], $b['akun']));
        $siswa = array_sum(array_column($baris, 'siswa'));
        $bobot = 0; $jumlah = 0;
        foreach ($baris as $b) if ($b['rata'] !== null) { $bobot += $b['siswa']; $jumlah += $b['rata'] * $b['siswa']; }
        $sepi = []; foreach ($akun as $a) if (!AkunService::ringkasan((int)$a['id'])) $sepi[] = $a['nama'];
        return ['baris' => $baris, 'akun' => count($akun), 'siswa' => $siswa, 'rata' => $bobot ? $jumlah / $bobot : null,
            'progres' => $siswa ? round(array_sum(array_map(fn($b) => $b['progres'] * $b['siswa'], $baris)) / $siswa) : 0,
            'perhatian' => array_sum(array_column($baris, 'perhatian')), 'sepi' => $sepi];
    }

    /** Dashboard operator: akun, peran, dan cakupan kelas di sekolah yang sama. */
    public static function operator(): array
    {
        $op = AkunService::operatorDari((int)session('akun_id'));
        $sekolah = AkunService::pusat()->table('sekolah_pusat')->where('id', $op->sekolah_pusat_id)->first();
        $akun = AkunService::pusat()->table('akun')->where('sekolah_pusat_id', $op->sekolah_pusat_id)->orderBy('nama')->get()->map(fn($a) => (array)$a)->all();
        $peran = []; $cakupan = array_fill(1, 6, []); $siswa = 0; $kosong = [];
        foreach ($akun as &$a) {
            $peran[$a['peran']] = ($peran[$a['peran']] ?? 0) + 1;
            $a['ringkas'] = AkunService::ringkasan((int)$a['id']);
            if ($a['peran'] === 'Wali Kelas' && !$a['ringkas']) $kosong[] = $a['nama'];
            foreach ($a['ringkas'] as $k => $n) { $cakupan[(int)$k][] = ['akun' => $a['nama'], 'n' => $n]; $siswa += $n; }
        }
        unset($a);
        return ['sekolah' => $sekolah, 'akun' => $akun, 'peran' => $peran, 'cakupan' => $cakupan, 'siswa' => $siswa, 'kosong' => $kosong,
            'aktif' => count(array_filter($akun, fn($a) => (int)$a['aktif'] === 1)), 'nonaktif' => count(array_filter($akun, fn($a) => (int)$a['aktif'] !== 1))];
    }
}
