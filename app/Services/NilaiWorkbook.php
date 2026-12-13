<?php

namespace App\Services;

use App\Support\KolomTp;
use App\Support\Xlsx;
use Illuminate\Support\Facades\DB;

/** Koordinat kolom pertama Lingkup Materi, indeks mulai nol. */
final class NilaiWorkbook
{
    private const LM = [
        'PPKn' => 6, 'BI' => 11, 'Mat' => 16, 'Seni Musik' => 26, 'Seni Tari' => 31,
        'Seni Rupa' => 36, 'Seni Teater' => 41, 'PJOK' => 46, 'B. Inggris' => 51,
        'Mulok 1' => 56, 'Mulok 2' => 61, 'Mulok 3' => 66, 'Mulok 4' => 71, 'Mulok 5' => 79,
    ];
    private const AGAMA = ['Hindu' => 5, 'Islam' => 10, 'Kristen' => 15, 'Katolik' => 20, 'Budha' => 25, 'Konghucu' => 30];

    public static function lembar(array $mapel, ?string $agama): array
    {
        if ($mapel['is_agama']) return isset(self::AGAMA[$agama]) ? [$agama] : [];
        if ($mapel['kelompok'] === 'seni') return ['Seni Musik', 'Seni Tari', 'Seni Rupa', 'Seni Teater'];
        if ($mapel['kelompok'] === 'mulok') return ['Mulok 1', 'Mulok 2', 'Mulok 3', 'Mulok 4', 'Mulok 5'];
        return ['PPKn', 'BI', 'Mat', 'PJOK', 'B. Inggris'];
    }

    private static function nama($value): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim((string)$value)));
    }

    public static function impor(string $path, array $mapel, ?string $agama, string $lembar): array
    {
        if (!in_array($lembar, self::lembar($mapel, $agama), true)) throw new \DomainException('Lembar tidak sesuai dengan jenis mata pelajaran.');
        $nilai = Xlsx::baca($path, $lembar, true);
        $lm = Xlsx::baca($path, $agama ? 'LM TP AGAMA' : 'INPUT LM TP', true);
        $profil = Xlsx::baca($path, 'profil sekolah', true);
        if (self::nama($nilai[6][1] ?? '') !== 'nama siswa') throw new \DomainException('Susunan lembar nilai berbeda dari workbook rapor.');
        if ((int)($profil[4][13] ?? 0) !== kls()) throw new \DomainException('Pilih tingkat kelas yang sama dengan profil workbook.');
        $sk = sekolah();
        $semester = strtoupper(trim((string)($profil[19][4] ?? '')));
        if (!in_array($semester, [(string)$sk['semester'], $sk['semester'] == 2 ? 'II' : 'I'], true)) {
            throw new \DomainException('Semester workbook berbeda dari profil sekolah yang sedang dibuka.');
        }
        $kolom = $agama ? self::AGAMA[$lembar] : self::LM[$lembar];
        $q = DB::table('siswa')->where('status_siswa', 'aktif')->where('sekolah_id', sid())->where('kelas', kls());
        if ($agama) $q->where('agama', $agama);
        $siswa = $q->get(['id', 'nama'])->groupBy(fn($s) => self::nama($s->nama));
        $hasil = ['ubah' => 0, 'baru_tp' => 0, 'siswa_cocok' => 0, 'kosong' => 0, 'dilewati' => []];
        $baris = [];
        $namaExcel = [];
        for ($r = 9; $r < 69; $r++) {
            $nama = self::nama($nilai[$r][1] ?? '');
            if ($nama !== '') $namaExcel[$nama][] = $r;
        }
        foreach ($namaExcel as $nama => $indices) {
            $cocok = $siswa->get($nama, collect());
            if (count($indices) !== 1 || $cocok->count() !== 1) {
                $hasil['dilewati'][] = 'Nama pada baris ' . ($indices[0] + 1) . ' belum cocok secara unik dengan daftar siswa.';
                continue;
            }
            $baris[$cocok->first()->id] = $nilai[$indices[0]];
        }
        if (!$baris) throw new \DomainException('Tidak ada nama siswa yang cocok. Periksa identitas siswa, pilihan lembar dan kelas.');
        $hasil['siswa_cocok'] = count($baris);
        DB::transaction(function () use ($lm, $kolom, $mapel, $agama, $baris, &$hasil) {
            foreach (['F' => 2, 'S' => 22, 'AS' => 34] as $jenis => $awal) {
                $akhir = $jenis === 'AS' ? 2 : KolomTp::batas($jenis);
                $q = DB::table('tp')->where('mapel_id', $mapel['id'])->where('jenis', $jenis);
                if ($agama) $q->where(fn($w) => $w->whereNull('agama')->orWhere('agama', $agama));
                $tersimpan = KolomTp::susun($q->orderBy('id')->get());
                for ($slot = 1; $slot <= $akhir; $slot++) {
                    $nilaiSlot = [];
                    foreach ($baris as $sid => $row) {
                        $v = $row[$awal + $slot - 1] ?? null;
                        if ($v === null || $v === '') continue;
                        if (!is_numeric($v) || $v < 0 || $v > 100) throw new \DomainException("Nilai $jenis kolom $slot harus berupa angka 0–100.");
                        $nilaiSlot[$sid] = (float)$v;
                    }
                    $materi = $lm[$slot + 3] ?? [];
                    $lingkup = trim((string)($materi[$kolom] ?? ''));
                    $nama = $jenis === 'F' ? trim((string)($materi[$kolom + 2] ?? '')) : $lingkup;
                    if ($jenis !== 'AS') {
                        if ($nama === '' && !$nilaiSlot) continue;
                        $tp = $tersimpan[$slot] ?? null;
                        $kol = ['nama' => $nama ?: ($tp->nama ?? "$jenis $slot"), 'urut' => $slot, 'lingkup' => $lingkup ?: ($tp->lingkup ?? null),
                            'kode' => $jenis === 'F' ? (trim((string)($materi[$kolom + 1] ?? '')) ?: "TP$slot") : null];
                        if ($tp) {
                            $tid = $tp->id;
                            DB::table('tp')->where('id', $tid)->update($kol);
                        } else {
                            $tid = DB::table('tp')->insertGetId($kol + ['jenis' => $jenis, 'mapel_id' => $mapel['id'], 'agama' => $agama]);
                            $hasil['baru_tp']++;
                        }
                    }
                    foreach ($nilaiSlot as $sid => $v) {
                        if ($jenis === 'AS') DB::table('sas')->updateOrInsert(['siswa_id' => $sid, 'mapel_id' => $mapel['id'], 'slot' => $slot], ['nilai' => $v]);
                        else DB::table('nilai')->updateOrInsert(['siswa_id' => $sid, 'tp_id' => $tid], ['nilai' => $v]);
                        $hasil['ubah']++;
                    }
                }
            }
        });
        return $hasil;
    }
}
