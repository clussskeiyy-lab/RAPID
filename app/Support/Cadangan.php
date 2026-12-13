<?php
namespace App\Support;

use ZipArchive;

/** Cadangan zip untuk database pusat dan seluruh database akun (salinan SQLite yang konsisten). */
class Cadangan
{
    public static function dir(): string { return storage_path('app/private/cadangan'); }

    private static function salin(string $sumber, string $tujuan): void
    {
        try {
            $p = new \PDO('sqlite:' . $sumber);
            $p->exec("VACUUM INTO '" . str_replace("'", "''", $tujuan) . "'");
            $p = null;
        } catch (\Throwable $e) {
            // SQLite lama tanpa VACUUM INTO: salin berkas biasa.
        }
        if (!is_file($tujuan)) copy($sumber, $tujuan);
    }

    /** Membuat cadangan baru dan memangkas yang lama. Mengembalikan jalur berkas zip. */
    public static function buat(): string
    {
        $dir = self::dir();
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $tmp = $dir . '/tmp-' . bin2hex(random_bytes(4));
        mkdir($tmp, 0775, true);

        $isi = [];   // [jalur di zip => berkas sementara]
        $pusat = (string) config('database.connections.pusat.database');
        if ($pusat !== '' && is_file($pusat)) { $s = $tmp . '/pusat.sqlite'; self::salin($pusat, $s); $isi['database/database.sqlite'] = $s; }
        foreach (glob(database_path('akun/akun-*.sqlite')) ?: [] as $f) {
            $s = $tmp . '/' . basename($f); self::salin($f, $s); $isi['database/akun/' . basename($f)] = $s;
        }

        $zip = $dir . '/cadangan-' . date('Ymd-His') . '.zip';
        $z = new ZipArchive();
        if ($z->open($zip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new \RuntimeException('Berkas cadangan tidak dapat dibuat.');
        foreach ($isi as $nama => $berkas) $z->addFile($berkas, $nama);
        $z->close();
        foreach ($isi as $berkas) @unlink($berkas);
        @rmdir($tmp);

        $semua = glob($dir . '/cadangan-*.zip') ?: [];
        sort($semua);
        $simpan = max(1, (int) config('rapor.cadangan_simpan', 14));
        foreach (array_slice($semua, 0, max(0, count($semua) - $simpan)) as $lama) @unlink($lama);
        return $zip;
    }

    public static function terakhir(): ?int
    {
        $semua = glob(self::dir() . '/cadangan-*.zip') ?: [];
        if (!$semua) return null;
        return max(array_map('filemtime', $semua));
    }

    /** Dipanggil saat masuk: membuat cadangan bila yang terakhir lebih dari 20 jam lalu. Tidak pernah melempar galat. */
    public static function jikaPerlu(): void
    {
        if (!config('rapor.cadangan_otomatis')) return;
        try {
            $t = self::terakhir();
            if ($t === null || time() - $t > 20 * 3600) self::buat();
        } catch (\Throwable $e) {
        }
    }
}
