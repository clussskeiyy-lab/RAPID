<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Tidak ada data contoh dan tidak ada akun bawaan. Operator pertama dibuat lewat halaman /masuk atau php artisan operator:buat. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Tidak ada data contoh. Buat operator pertama lewat halaman /masuk atau: php artisan operator:buat');
    }
}
