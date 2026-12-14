<?php

namespace App\Support;

final class NilaiRapor
{
    /** Lembar mapel, kolom AK:AN dan BB:BF. */
    public static function akhir(array $rata, array $bobot): ?int
    {
        $jumlah = 0;
        $pembagi = 0;
        foreach ($rata as $i => $nilai) {
            if ($nilai !== null) {
                $jumlah += $nilai * $bobot[$i];
                $pembagi += $bobot[$i];
            }
        }
        return $pembagi > 0 ? (int) round($jumlah / $pembagi) : null;
    }
}
