<?php
namespace App\Services;

use App\Support\Xlsx;
use Illuminate\Support\Facades\DB;

/**
 * Unggah nilai harian (formatif), sumatif lingkup materi, dan sumatif akhir semester (SAS) dari Excel/CSV.
 * Nilai yang masuk langsung menjadi bahan nilai rapor (NA = (bF*F + bS*S + bAS*AS) / jumlah bobot).
 * Kolom TP ditulis "F | nama TP" (formatif) atau "S | nama lingkup materi" (sumatif); kolom "SAS" untuk sumatif akhir semester.
 */
class NilaiImpor
{
    private static function norm($t): string { return mb_strtolower(preg_replace('/\s+/', ' ', trim((string)$t))); }

    private static function mapel(int $id): array
    {
        $m = DB::table('mapel')->where('sekolah_id', sid())->where('kelas', kls())->where('id', $id)->first();
        if (!$m) throw new \RuntimeException('Mata pelajaran tidak ditemukan.');
        return (array)$m;
    }

    private static function siswa(array $mapel, ?string $agama): array
    {
        $q = DB::table('siswa')->where('status_siswa', 'aktif')->where('sekolah_id', sid())->where('kelas', kls())->orderBy('nama');
        if ($mapel['is_agama'] && $agama) $q->where('agama', $agama);
        return $q->get()->map(fn($r) => (array)$r)->all();
    }

    private static function tpDaftar(array $mapel, ?string $agama): array
    {
        $q = DB::table('tp')->where('mapel_id', $mapel['id']);
        if ($mapel['is_agama']) $q->where(fn($w) => $w->whereNull('agama')->orWhere('agama', $agama));
        return $q->orderByRaw("case jenis when 'F' then 0 else 1 end")->orderBy('id')->get()->map(fn($r) => (array)$r)->all();
    }

    /** Templat berisi siswa dan nilai yang sudah ada, siap diedit lalu diunggah kembali. Mengembalikan path berkas .xlsx. */
    public static function templat(int $mapelId, ?string $agama = null): string
    {
        $mapel = self::mapel($mapelId);
        $siswa = self::siswa($mapel, $agama); $tp = self::tpDaftar($mapel, $agama);
        $kepala = ['No', 'NIS', 'Nama'];
        foreach ($tp as $t) $kepala[] = $t['jenis'] . ' | ' . $t['nama'];
        $kepala[] = 'SAS';
        $kepala[] = 'SAT';
        $baris = [$kepala];
        foreach ($siswa as $i => $s) {
            $r = [$i + 1, (string)$s['nis'], $s['nama']];
            foreach ($tp as $t) $r[] = DB::table('nilai')->where('siswa_id', $s['id'])->where('tp_id', $t['id'])->value('nilai');
            foreach ([1, 2] as $sl) $r[] = DB::table('sas')->where('siswa_id', $s['id'])->where('mapel_id', $mapel['id'])->where('slot', $sl)->value('nilai');
            $baris[] = $r;
        }
        $lebar = [5, 14, 30]; foreach ($tp as $_) $lebar[] = 26; $lebar[] = 8; $lebar[] = 8;
        return Xlsx::tulis($baris, mb_substr($mapel['nama'], 0, 28), $lebar);
    }

    /** @return array{ubah:int, baru_tp:int, siswa_cocok:int, dilewati:array, kosong:int} */
    public static function impor(string $path, int $mapelId, ?string $agama = null, bool $kosongkan = false): array
    {
        $mapel = self::mapel($mapelId);
        $baris = Xlsx::baca($path);
        // Cari baris judul: baris pertama yang memuat kolom "Nama".
        $h = null;
        foreach ($baris as $i => $r) { foreach ($r as $v) if (self::norm($v) === 'nama') { $h = $i; break 2; } }
        if ($h === null) throw new \RuntimeException('Baris judul tidak ditemukan. Pastikan ada kolom "Nama" (gunakan templat dari halaman ini).');
        $kepala = $baris[$h];
        $kolNis = $kolNisn = $kolNama = null; $kolSas = []; $kolTp = [];
        foreach ($kepala as $c => $v) {
            $n = self::norm($v);
            if ($n === 'nis') $kolNis = $c; elseif ($n === 'nisn') $kolNisn = $c; elseif ($n === 'nama') $kolNama = $c;
            elseif (in_array($n, ['sas', 'as', 'sas 1', 'as 1', 'sumatif akhir semester', 'sumatif akhir'])) $kolSas[1] = $c;
            elseif (in_array($n, ['sat', 'sas 2', 'as 2', 'sas2'])) $kolSas[2] = $c;
            elseif (preg_match('/^\s*([FS])\s*[|:\-]\s*(.+)$/iu', (string)$v, $m)) $kolTp[$c] = [strtoupper($m[1]), trim($m[2])];
        }
        if (!$kolTp && !$kolSas) throw new \RuntimeException('Tidak ada kolom nilai. Beri judul kolom "F | nama TP", "S | lingkup materi", atau "SAS"/"SAT".');

        $siswa = self::siswa($mapel, $agama);
        $perNis = []; $perNisn = []; $perNama = [];
        foreach ($siswa as $s) {
            if (trim((string)$s['nis']) !== '') $perNis[self::norm($s['nis'])] = $s;
            if (trim((string)$s['nisn']) !== '') $perNisn[self::norm($s['nisn'])] = $s;
            $perNama[self::norm($s['nama'])] = $s;
        }
        $tp = self::tpDaftar($mapel, $agama); $petaTp = [];
        foreach ($tp as $t) $petaTp[$t['jenis'] . '|' . self::norm($t['nama'])] = $t['id'];

        $hasil = ['ubah' => 0, 'baru_tp' => 0, 'siswa_cocok' => 0, 'kosong' => 0, 'dilewati' => []];
        $angka = function ($v) {
            if ($v === null || $v === '') return null;
            if (is_string($v)) { $v = str_replace(',', '.', trim($v)); if (!is_numeric($v)) return false; }
            return (float)$v;
        };
        DB::transaction(function () use (&$hasil, $baris, $h, $kolNis, $kolNisn, $kolNama, $kolSas, $kolTp, $perNis, $perNisn, $perNama, &$petaTp, $mapel, $agama, $kosongkan, $angka) {
            // TP baru dari judul kolom dibuat sekali di awal.
            foreach ($kolTp as $c => [$j, $nama]) {
                $k = $j . '|' . self::norm($nama);
                if (!isset($petaTp[$k])) {
                    $q = DB::table('tp')->where('mapel_id', $mapel['id'])->where('jenis', $j);
                    if ($agama) $q->where(fn($w) => $w->whereNull('agama')->orWhere('agama', $agama));
                    $urut = \App\Support\KolomTp::kosong(\App\Support\KolomTp::susun($q->orderBy('id')->get()), $j);
                    $petaTp[$k] = DB::table('tp')->insertGetId(['mapel_id' => $mapel['id'], 'jenis' => $j, 'nama' => $nama, 'agama' => $mapel['is_agama'] ? $agama : null,
                        'kode' => $j === 'F' ? 'TP' . $urut : null, 'lingkup' => $j === 'S' ? $nama : null, 'urut' => $urut]);
                    $hasil['baru_tp']++;
                }
            }
            for ($i = $h + 1; $i < count($baris); $i++) {
                $r = $baris[$i];
                $nis = $kolNis !== null ? self::norm($r[$kolNis] ?? '') : ''; $nisn = $kolNisn !== null ? self::norm($r[$kolNisn] ?? '') : ''; $nama = self::norm($r[$kolNama] ?? '');
                if ($nis === '' && $nisn === '' && $nama === '') continue;
                $s = ($nis !== '' ? ($perNis[$nis] ?? null) : null) ?? ($nisn !== '' ? ($perNisn[$nisn] ?? null) : null) ?? ($nama !== '' ? ($perNama[$nama] ?? null) : null);
                if (!$s) { $hasil['dilewati'][] = 'Baris ' . ($i + 1) . ': siswa "' . trim((string)($r[$kolNama] ?? '')) . '" tidak ditemukan di kelas ini' . ($mapel['is_agama'] ? ' (agama ' . $agama . ')' : '') . '.'; continue; }
                $hasil['siswa_cocok']++;
                foreach ($kolTp as $c => [$j, $namaTp]) {
                    $v = $angka($r[$c] ?? null); $tid = $petaTp[$j . '|' . self::norm($namaTp)];
                    if ($v === false || ($v !== null && ($v < 0 || $v > 100))) { $hasil['dilewati'][] = 'Baris ' . ($i + 1) . ', kolom "' . $namaTp . '": nilai "' . $r[$c] . '" bukan angka 0-100.'; continue; }
                    if ($v === null) {
                        if ($kosongkan) { DB::table('nilai')->where('siswa_id', $s['id'])->where('tp_id', $tid)->delete(); $hasil['kosong']++; }
                        continue;
                    }
                    DB::table('nilai')->where('siswa_id', $s['id'])->where('tp_id', $tid)->delete();
                    DB::table('nilai')->insert(['siswa_id' => $s['id'], 'tp_id' => $tid, 'nilai' => $v]); $hasil['ubah']++;
                }
                foreach ($kolSas as $slot => $kc) {
                    $v = $angka($r[$kc] ?? null);
                    $kunci = ['siswa_id' => $s['id'], 'mapel_id' => $mapel['id'], 'slot' => $slot];
                    if ($v === false || ($v !== null && ($v < 0 || $v > 100))) $hasil['dilewati'][] = 'Baris ' . ($i + 1) . ', kolom ' . ($slot === 1 ? 'SAS' : 'SAT') . ': nilai "' . $r[$kc] . '" bukan angka 0-100.';
                    elseif ($v === null) { if ($kosongkan) { DB::table('sas')->where($kunci)->delete(); $hasil['kosong']++; } }
                    else { DB::table('sas')->where($kunci)->delete(); DB::table('sas')->insert($kunci + ['nilai' => $v]); $hasil['ubah']++; }
                }
            }
        });
        return $hasil;
    }
}
