<?php
namespace App\Console\Commands;

use App\Services\AkunService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class BuatOperator extends Command
{
    protected $signature = 'operator:buat {username} {nama} {sekolah} {--password= : Kata sandi (kosongkan untuk diminta lewat prompt)} {--peran=Operator Sekolah : Operator Sekolah atau Kepala Sekolah}';
    protected $description = 'Membuat akun Operator Sekolah, atau menjadikan akun yang sudah ada sebagai operator sekolahnya.';

    public function handle(): int
    {
        $peran = in_array($this->option('peran'), AkunService::TANPA_KELAS) ? $this->option('peran') : AkunService::OPERATOR;
        $username = mb_strtolower(trim($this->argument('username')));
        $sekolah = trim($this->argument('sekolah'));
        $pusat = AkunService::pusat();
        $spid = AkunService::sekolahPusat($sekolah, true);
        $ada = $pusat->table('akun')->where('username', $username)->first();

        if ($ada) {
            if ((int)$ada->sekolah_pusat_id !== (int)$spid) { $this->error('Akun itu terdaftar di sekolah lain. Gunakan nama sekolah yang sama dengan akunnya.'); return self::FAILURE; }
            $upd = ['peran' => $peran, 'aktif' => 1];
            if ($this->option('password')) {
                if ($m = AkunService::cekSandi((string)$this->option('password'), $username)) { $this->error($m); return self::FAILURE; }
                $upd['password'] = Hash::make($this->option('password'));
            }
            $pusat->table('akun')->where('id', $ada->id)->update($upd);
            $this->info("Akun {$username} sekarang {$peran} untuk {$sekolah}.");
            return self::SUCCESS;
        }

        $password = $this->option('password') ?: $this->secret('Kata sandi (minimal ' . config('rapor.sandi_min', 10) . ' karakter, memuat huruf dan angka)');
        if ($m = AkunService::cekSandi((string)$password, $username)) { $this->error($m); return self::FAILURE; }
        // Profil sekolah disalin dari akun pertama di sekolah itu (bila ada).
        $contoh = $pusat->table('akun')->where('sekolah_pusat_id', $spid)->orderBy('id')->value('id');
        AkunService::buat(['nama' => $this->argument('nama'), 'username' => $username, 'password' => $password, 'peran' => $peran, 'nama_sekolah' => $sekolah], (int)$spid, $contoh ? (int)$contoh : null);
        $this->info("{$peran} {$username} dibuat untuk {$sekolah}.");
        return self::SUCCESS;
    }
}
