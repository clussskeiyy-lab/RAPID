<?php
namespace App\Console\Commands;

use App\Support\Cadangan;
use Illuminate\Console\Command;

class CadanganRapor extends Command
{
    protected $signature = 'rapor:cadangan';
    protected $description = 'Membuat cadangan (zip) database pusat dan database semua akun.';

    public function handle(): int
    {
        try {
            $this->info('Cadangan dibuat: ' . Cadangan::buat());
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
