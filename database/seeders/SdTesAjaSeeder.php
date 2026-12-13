<?php

namespace Database\Seeders;

use App\Http\Controllers\GerbangController;
use App\Services\AkunService;
use App\Support\AkunDb;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SdTesAjaSeeder extends Seeder
{
    public function run(): void
    {
        $nama = 'SD TES AJA';
        $akun = [
            'operator' => ['Operator Demo', 'Operator Sekolah'],
            'wali' => ['Bu Mira', 'Wali Kelas'],
            'guru' => ['Pak Adi', 'Wali Kelas'],
            'pjok' => ['Bu Sari', 'Guru Mapel'],
            'kepsek' => ['Pak Budi', 'Kepala Sekolah'],
        ];
        $pusat = AkunService::pusat();
        $password = Str::random(14);
        $pusat->transaction(function () use ($pusat, $nama, $akun, $password) {
            $sekolah = AkunService::sekolahPusat($nama);
            $usernames = array_map(fn ($k) => 'tes.'.$k, array_keys($akun));
            if (AkunService::jumlahAkun($sekolah) || $pusat->table('akun')->whereIn('username', $usernames)->exists()) {
                throw new \RuntimeException('SD TES AJA sudah memiliki akun atau username tes sudah dipakai. Akun lama tetap tersimpan.');
            }
            $id = [];
            foreach ($akun as $k => [$orang, $peran]) {
                $id[$k] = AkunService::buat(['nama'=>$orang, 'peran'=>$peran, 'username'=>'tes.'.$k,
                    'password'=>$password, 'nama_sekolah'=>$nama], $sekolah);
            }
            AkunDb::pakai($id['wali']);
            foreach ([1, 2] as $kelas) {
                GerbangController::siapkanKelas(1, $kelas);
                DB::table('kelas')->where('sekolah_id', 1)->where('tingkat', $kelas)->update(['guru'=>'Bu Mira','rombel'=>'A']);
                foreach (['Alya','Bima'] as $murid) {
                    DB::table('siswa')->insert(['nama'=>$murid.' Demo '.$kelas, 'agama'=>'Islam','sekolah_id'=>1, 'kelas'=>$kelas]);
                }
                foreach (['guru'=>'Matematika','pjok'=>'Pendidikan Jasmani, Olahraga dan Kesehatan'] as $k=>$mapel) {
                    $m = DB::table('mapel')->where('kelas',$kelas)->where('nama',$mapel)->firstOrFail();
                    DB::table('tp')->insert(['mapel_id'=>$m->id,'jenis'=>'F','kode'=>'TP1','urut'=>1,
                        'nama'=>$k === 'pjok' ? 'Mempraktikkan gerak dasar' : 'Mengurutkan bilangan']);
                    $pusat->table('tugas_mengajar')->insert(['guru_id'=>$id[$k],'wali_id'=>$id['wali'],'kelas'=>$kelas,'mapel_id'=>$m->id]);
                }
            }
        });
        $this->command->info('Lima akun SD TES AJA siap. Password awal semua akun: '.$password);
        $this->command->line('Username: tes.operator, tes.wali, tes.guru, tes.pjok, tes.kepsek');
    }
}
