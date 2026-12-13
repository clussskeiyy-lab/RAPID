<?php

namespace App\Support;

use Illuminate\Support\Collection;

final class KolomTp
{
    public static function batas(string $jenis): int
    {
        return $jenis === 'F' ? 20 : 12;
    }

    /** Pertahankan posisi lama. TP tanpa nomor memakai kolom kosong menurut urutan ID. */
    public static function susun(Collection $rows): array
    {
        $posisi = [];
        $menunggu = [];
        foreach ($rows as $row) {
            $slot = (int)$row->urut;
            if ($slot > 0 && !isset($posisi[$slot])) $posisi[$slot] = $row;
            else $menunggu[] = $row;
        }
        $slot = 1;
        foreach ($menunggu as $row) {
            while (isset($posisi[$slot])) $slot++;
            $posisi[$slot++] = $row;
        }
        ksort($posisi);
        return $posisi;
    }

    public static function kosong(array $posisi, string $jenis): int
    {
        for ($slot = 1; $slot <= self::batas($jenis); $slot++) {
            if (!isset($posisi[$slot])) return $slot;
        }
        throw new \DomainException('Semua kolom ' . ($jenis === 'F' ? 'formatif' : 'sumatif') . ' sudah digunakan.');
    }
}
