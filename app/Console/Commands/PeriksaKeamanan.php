<?php
namespace App\Console\Commands;

use App\Support\Cadangan;
use Illuminate\Console\Command;

class PeriksaKeamanan extends Command
{
    protected $signature = 'rapor:periksa';
    protected $description = 'Memeriksa pengaturan keamanan instalasi (.env, HTTPS, pendaftaran, cadangan).';

    public function handle(): int
    {
        $masalah = 0;
        $cek = function (string $nama, bool $baik, string $saran) use (&$masalah) {
            if (!$baik) $masalah++;
            $this->components->twoColumnDetail($nama, $baik ? '<fg=green>OK</>' : '<fg=red>PERLU DIPERBAIKI</> - ' . $saran);
        };
        $cek('APP_DEBUG nonaktif', !config('app.debug'), 'ubah APP_DEBUG=false di .env');
        $cek('APP_ENV production', config('app.env') === 'production', 'ubah APP_ENV=production di .env');
        $cek('APP_KEY terisi', (string) config('app.key') !== '', 'jalankan php artisan key:generate');
        $cek('Sesi dienkripsi', (bool) config('session.encrypt'), 'ubah SESSION_ENCRYPT=true di .env');
        $cek('Alamat memakai HTTPS', str_starts_with((string) config('app.url'), 'https://'), 'pasang HTTPS dan ubah APP_URL (abaikan bila hanya dipakai di komputer sendiri)');
        $cek('Pendaftaran mandiri tertutup', !config('rapor.pendaftaran_terbuka'), 'ubah RAPOR_PENDAFTARAN_TERBUKA=false di .env');
        $cek('Kata sandi minimal 10 karakter', (int) config('rapor.sandi_min') >= 10, 'ubah RAPOR_SANDI_MIN=10 di .env');
        $t = Cadangan::terakhir();
        $cek('Cadangan dibuat dalam 3 hari terakhir', $t !== null && time() - $t < 3 * 86400, 'jalankan php artisan rapor:cadangan');
        $this->newLine();
        $masalah ? $this->warn("$masalah hal perlu diperbaiki.") : $this->info('Semua pemeriksaan lolos.');
        return $masalah ? self::FAILURE : self::SUCCESS;
    }
}
