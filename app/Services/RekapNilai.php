<?php

namespace App\Services;

use App\Support\KolomTp;
use App\Support\NilaiRapor;
use Illuminate\Support\Facades\DB;

final class RekapNilai
{
    /** Muat TP dan nilai hanya untuk siswa dan mata pelajaran yang sedang dibuka. */
    public static function muat(array $siswa, array $mapel): array
    {
        $ids = array_column($siswa, 'id');
        $mids = array_column($mapel, 'id');
        $kolom = DB::table('tp')->whereIn('mapel_id', $mids)->orderBy('id')->get()->groupBy('mapel_id');
        $angka = [];
        foreach (DB::table('nilai')->join('tp', 'tp.id', '=', 'nilai.tp_id')->whereIn('tp.mapel_id', $mids)
            ->whereIn('siswa_id', $ids)->whereNotNull('nilai.nilai')->get(['siswa_id', 'tp_id', 'nilai.nilai']) as $v) {
            $angka[$v->siswa_id][$v->tp_id] = $v->nilai;
        }
        $sas = [];
        foreach (DB::table('sas')->whereIn('mapel_id', $mids)->whereIn('siswa_id', $ids)->whereNotNull('nilai')->get() as $v) {
            $sas[$v->siswa_id][$v->mapel_id][$v->slot] = $v->nilai;
        }

        $hasil = [];
        $bobot = bobotNilai();
        foreach ($mapel as $m) {
            $mid = $m['id'];
            $perAgama = [];
            foreach ($siswa as $s) {
                $id = $s['id'];
                $agama = $m['is_agama'] ? (string)$s['agama'] : '';
                if (!isset($perAgama[$agama])) {
                    $tp = $kolom->get($mid, collect());
                    if ($m['is_agama']) $tp = $tp->filter(fn($t) => $t->agama === null || $t->agama === $agama);
                    $perAgama[$agama] = [
                        'F' => KolomTp::susun($tp->where('jenis', 'F')),
                        'S' => $tp->where('jenis', 'S'),
                    ];
                }
                $formatif = []; $sumatif = []; $tinggi = null; $rendah = null;
                foreach ($perAgama[$agama]['F'] as $slot => $t) {
                    $v = $angka[$id][$t->id] ?? null;
                    if ($v === null) continue;
                    $formatif[] = $v;
                    $capaian = ['nilai' => $v, 'nama' => $t->nama, 'k' => $slot];
                    if ($tinggi === null || $v > $tinggi['nilai']) $tinggi = $capaian;
                    if ($rendah === null || $v < $rendah['nilai']) $rendah = $capaian;
                }
                foreach ($perAgama[$agama]['S'] as $t) {
                    if (isset($angka[$id][$t->id])) $sumatif[] = $angka[$id][$t->id];
                }
                $F = rata($formatif); $S = rata($sumatif); $AS = rata($sas[$id][$mid] ?? []);
                $na = NilaiRapor::akhir([$F, $S, $AS], $bobot);
                $hasil[$id][$mid] = compact('F', 'S', 'AS', 'na', 'tinggi', 'rendah');
            }
        }
        return compact('angka', 'sas', 'hasil');
    }
}
