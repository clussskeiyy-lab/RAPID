<?php
use Illuminate\Support\Facades\DB;

if (!function_exists('arr')) {
    function arr($koleksi) { return $koleksi->map(fn($r) => (array)$r)->all(); }
}
if (!function_exists('sid')) {
    function sid() { return (int)request()->attributes->get('sekolah_tugas', session('sekolah_id', 1)); }
}
// Tingkat kelas yang sedang dibuka (1-6 SD).
if (!function_exists('kls')) {
    function kls() { return max(1, min(6, (int)request()->attributes->get('kelas_tugas', session('kelas', 4)))); }
}
if (!function_exists('romawi')) {
    function romawi($n) { return ['', 'I', 'II', 'III', 'IV', 'V', 'VI'][max(1, min(6, (int)$n))]; }
}
// Profil sekolah + data kelas yang sedang dibuka (label kelas, rombel, guru, NIP guru).
if (!function_exists('sekolah')) {
    function sekolah() {
        $s = (array)DB::table('sekolah')->where('id', sid())->first();
        if (session('akun_id') && !request()->attributes->get('arsip_baca')) {
            $pusat = DB::connection('pusat')->table('akun as a')->join('sekolah_pusat as s', 's.id', '=', 'a.sekolah_pusat_id')
                ->where('a.id', session('akun_id'))->value('s.profil_bersama');
            $s = array_replace($s, json_decode($pusat ?? '{}', true) ?: []);
        }
        $k = (array)DB::table('kelas')->where('sekolah_id', sid())->where('tingkat', kls())->first();
        if ($periode = request()->attributes->get('periode_rapor')) {
            [$tahun, $semester] = array_pad(explode(' · ', $periode, 2), 2, 'Ganjil');
            $s['tahun'] = $tahun;
            $s['semester'] = $semester === 'Genap' ? 2 : 1;
        }
        $s['tingkat']  = kls();
        $s['rombel']   = $k['rombel'] ?? '';
        $s['kelas']    = trim(romawi(kls()) . ' ' . $s['rombel']);
        $s['guru']     = $k['guru'] ?? ($s['guru'] ?? '');
        $s['nip_guru'] = $k['nip_guru'] ?? ($s['nip_guru'] ?? '');
        return $s;
    }
}
if (!function_exists('akun')) {
    function akun() { return (array)DB::connection('pusat')->table('akun')->where('id', session('akun_id'))->first(); }
}
if (!function_exists('rata')) {
    function rata($a) { return count($a) ? array_sum($a) / count($a) : null; }
}

// Rumus rapor sistem terbaru (lembar KKM Excel): NA = (bF*F + bS*S + bAS*AS) / jumlah bobot komponen dengan rata-rata terisi, termasuk nol.
// Bobot bawaan 1 : 1 : 1 dan bisa diubah di halaman Mapel & KKTP.
// Capaian tertinggi/terendah diambil dari nilai FORMATIF saja.
// TP agama hanya dihitung untuk siswa yang beragama sama dengan TP tersebut.
if (!function_exists('bobotNilai')) {
    function bobotNilai() {
        static $cache = [];
        $id = DB::connection()->getDatabaseName() . '|' . sid();
        if (!isset($cache[$id])) {
            $r = (array)DB::table('sekolah')->where('id', sid())->first(['bobot_f', 'bobot_s', 'bobot_as']);
            $cache[$id] = [max(0, (float)($r['bobot_f'] ?? 1)), max(0, (float)($r['bobot_s'] ?? 1)), max(0, (float)($r['bobot_as'] ?? 1))];
        }
        return $cache[$id];
    }
}
// Rentang predikat seperti lembar KKM di Excel: 88-100 sangat baik, 74-87 baik, 60-73 cukup, 0-59 perlu bimbingan.
if (!function_exists('predikat')) {
    function predikat($na, $batas = [88, 74, 60]) {
        if ($na === null) return null;
        return $na >= $batas[0] ? 'Sangat baik' : ($na >= $batas[1] ? 'Baik' : ($na >= $batas[2] ? 'Cukup' : 'Perlu bimbingan'));
    }
}
if (!function_exists('awalKecil')) {
    function awalKecil($t) { $t = trim((string)$t); return $t === '' ? '' : mb_strtolower(mb_substr($t, 0, 1)) . mb_substr($t, 1); }
}
if (!function_exists('panggilan')) {
    function panggilan($s) {
        $p = trim((string)($s['panggilan'] ?? ''));
        if ($p !== '') return $p;
        $kata = preg_split('/\s+/', trim((string)($s['nama'] ?? '')));
        return $kata[0] ?? '';
    }
}
// Deskripsi capaian seperti kolom "Capaian Kompetensi" di Excel: dua kalimat, tertinggi lalu terendah.
// Dengan rentang predikat: "<Nama> menunjukkan penguasaan yang baik dalam <TP>." (nilai < 60: "perlu bimbingan dalam").
// Tanpa rentang predikat: kalimat pertama "menunjukkan penguasaan dalam", kalimat kedua "perlu bimbingan dalam".
if (!function_exists('deskripsi')) {
    function deskripsi($siswa, $h, $kktp, $sk = []) {
        $nama = is_array($siswa) ? panggilan($siswa) : (string)$siswa;
        if ($h['na'] === null) return ['-'];
        if ($h['tinggi'] === null) return ['-'];
        $kata = ($sk['kata_capaian'] ?? '') === 'pemahaman' ? 'pemahaman' : 'penguasaan';
        $tp = function ($t) { $t = trim((string)$t); return $t === '' ? '' : (str_ends_with($t, '.') ? $t : $t . '.'); };
        $opsi = opsiRapor($sk);
        if (!$opsi['panggilan']) $nama = '';
        $kal = function ($tpRow, $tinggi) use ($nama, $kata, $sk, $tp, $opsi) {
            if (!empty($sk['pakai_predikat'])) {
                $n = $tpRow['nilai']; $p = predikat($n, $opsi['batas']);
                $awal = ($n < 1 || $p === 'Perlu bimbingan') ? 'perlu bimbingan dalam' : "menunjukkan $kata yang " . mb_strtolower($p) . ' dalam';
            } else $awal = $tinggi ? "menunjukkan $kata dalam" : 'perlu bimbingan dalam';
            if ($nama === '') $awal = ucfirst($awal);
            return trim("$nama $awal " . $tp($tpRow['nama']));
        };
        return [$kal($h['tinggi'], true), $kal($h['rendah'] ?? $h['tinggi'], false)];
    }
}
if (!function_exists('fmt')) {
    function fmt($x) { return $x === null ? '-' : (floor($x) == $x ? (int)$x : number_format($x, 1)); }
}
if (!function_exists('fase')) {
    function fase($tingkat) { return $tingkat <= 2 ? 'A' : ($tingkat <= 4 ? 'B' : 'C'); }
}
if (!function_exists('hariBulan')) {
    function hariBulan($v) {
        $v = trim((string)$v);
        if ($v === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return $v;
        $b = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return (int)substr($v, 8, 2) . ' ' . $b[(int)substr($v, 5, 2)] . ' ' . substr($v, 0, 4);
    }
}
if (!function_exists('labelPeringkat')) {
    function labelPeringkat($n) {
        $k = [1 => 'Pertama', 2 => 'Kedua', 3 => 'Ketiga', 4 => 'Keempat', 5 => 'Kelima', 6 => 'Keenam', 7 => 'Ketujuh', 8 => 'Kedelapan', 9 => 'Kesembilan', 10 => 'Kesepuluh'];
        return $k[$n] ?? "ke-$n";
    }
}
// Mata pelajaran kelas yang sedang dibuka, sudah diurutkan.
if (!function_exists('mapelKelas')) {
    function mapelKelas($semua = false) {
        $q = DB::table('mapel')->where('sekolah_id', sid())->where('kelas', kls());
        if (!$semua) $q->where('aktif', 1);
        return arr($q->orderBy('id')->get());
    }
}
// Rekap nilai seluruh siswa + peringkat (dipakai leger, sertifikat, dan catatan otomatis rapor).
if (!function_exists('rekapKelas')) {
    function rekapKelas(bool $termasukArsip = false, bool $hanyaAktif = false) {
        $mapel = mapelKelas();
        $rows = [];
        $q = DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls());
        if ($hanyaAktif) $q->where('status_siswa','aktif');
        elseif (!$termasukArsip) $q->whereIn('status_siswa', ['aktif','lulus']);
        $siswa = arr($q->orderBy('nama')->get());
        $hasil = \App\Services\RekapNilai::muat($siswa, $mapel)['hasil'];
        foreach ($siswa as $s) {
            $na = []; $total = 0; $n = 0;
            foreach ($mapel as $m) {
                $v = $hasil[$s['id']][$m['id']]['na'];
                $na[] = $v;
                if ($v !== null) { $total += $v; $n++; }
            }
            $rows[] = ['id' => $s['id'], 'nama' => $s['nama'], 'na' => $na, 'total' => $total, 'rata' => $n ? $total / $n : null, 'n' => $n];
        }
        $urut = array_column($rows, 'total'); rsort($urut);
        foreach ($rows as &$r) $r['rank'] = $r['n'] ? array_search($r['total'], $urut) + 1 : null;
        unset($r);
        return ['mapel' => $mapel, 'rows' => $rows, 'hasil' => $hasil];
    }
}
// Catatan guru di rapor (lembar "Saran" di Excel): saran guru, lalu tambahan "(Ranking N dari M siswa)" sesuai pilihan:
// saran = saran saja; ranking10 = ranking hanya untuk peringkat 1-10; ranking = ranking semua siswa.
if (!function_exists('catatanAkhir')) {
    function catatanAkhir($saran, $rank, $jumlah, $mode = 'saran') {
        $saran = trim((string)$saran);
        if ($rank && ($mode === 'ranking' || ($mode === 'ranking10' && $rank <= 10)))
            $saran = trim($saran . " (Ranking $rank dari $jumlah siswa)");
        return $saran;
    }
}
// Ekstrakurikuler siswa (maksimal 5): ekskul utama + ekskul_json.
if (!function_exists('daftarEkskul')) {
    function daftarEkskul($s) {
        $out = [];
        if (trim((string)($s['ekskul'] ?? '')) !== '') $out[] = ['nama' => $s['ekskul'], 'desk' => $s['ekskul_desk'] ?? ''];
        foreach ((array)json_decode($s['ekskul_json'] ?? '[]', true) as $e)
            if (trim((string)($e['nama'] ?? '')) !== '') $out[] = ['nama' => $e['nama'], 'desk' => $e['desk'] ?? ''];
        return array_slice($out, 0, 5);
    }
}

// ---- Profil Pelajar Pancasila (P5): dimensi, elemen, sub-elemen dan target per fase (lembar DIMENSI di Excel) ----
if (!function_exists('p5Dimensi')) {
    function p5Dimensi() {
        static $d = null;
        if ($d === null) $d = json_decode(file_get_contents(database_path('data/p5-dimensi.json')), true) ?: [];
        return $d;
    }
}
// Kunci "d.e.s" -> ['dim' => i, 'dimensi' => nama, 'elemen' => nama, 'sub' => nama, 'target' => [A, B, C]]
if (!function_exists('p5Sub')) {
    function p5Sub($kunci) {
        [$d, $e, $s] = array_map('intval', explode('.', $kunci) + [0, 0, 0]);
        $x = p5Dimensi()[$d]['elemen'][$e]['sub'][$s] ?? null;
        if (!$x) return null;
        return ['dim' => $d, 'dimensi' => p5Dimensi()[$d]['nama'], 'elemen' => p5Dimensi()[$d]['elemen'][$e]['nama'], 'sub' => $x['nama'],
            'target' => ['A' => $x['A'], 'B' => $x['B'], 'C' => $x['C']]];
    }
}
if (!function_exists('p5Level')) {
    function p5Level() {
        return ['BB' => ['Belum Berkembang', 'Siswa masih membutuhkan bimbingan dalam mengembangkan kemampuan'],
                'MB' => ['Mulai Berkembang', 'Siswa mulai mengembangkan kemampuan namun masih belum ajek'],
                'BSH' => ['Berkembang Sesuai Harapan', 'Siswa telah mengembangkan kemampuan hingga berada dalam tahap ajek'],
                'SB' => ['Sangat Berkembang', 'Siswa mengembangkan kemampuannya melampaui harapan']];
    }
}

// ---- Peran akun ----
if (!function_exists('peranAktor')) {
    function peranAktor() { return \App\Services\AkunService::peranAkun((int)session('akun_id')) ?: 'Guru Mapel'; }
}
// Peran yang menentukan hak akses: operator yang mengelola / kepala sekolah yang melihat data akun lain bekerja sebagai Wali Kelas.
if (!function_exists('peranEfektif')) {
    function peranEfektif() { return session('kelola_akun_id') ? 'Wali Kelas' : peranAktor(); }
}
if (!function_exists('boleh')) {
    function boleh($segmen) {
        $a = config('peran.' . peranEfektif() . '.akses', []);
        return $a === '*' || in_array($segmen, (array)$a) || in_array($segmen, config('peran.selalu', []));
    }
}
if (!function_exists('modeLihat')) {
    function modeLihat() { return session('kelola_akun_id') && session('kelola_mode') === 'lihat'; }
}

if (!function_exists('opsiRapor')) {
function opsiRapor(array $sk): array
{
    $opsi = json_decode($sk['opsi_rapor'] ?? '{}', true) ?: [];
    return $opsi + ['panggilan' => true, 'kktp' => false, 'projek' => true, 'batas' => [88, 74, 60]];
}
}
