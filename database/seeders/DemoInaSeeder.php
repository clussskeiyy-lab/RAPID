<?php

namespace Database\Seeders;

use App\Http\Controllers\GerbangController;
use App\Services\AkunService;
use App\Support\AkunDb;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoInaSeeder extends Seeder
{
    public function run(): void
    {
        $db = AkunService::pusat();
        $nama = 'SD Demo RAPID';
        $password = 'A7'.Str::random(14);
        if ($db->table('akun')->exists() || AkunService::sekolahPusat($nama,false)) {
            throw new \RuntimeException('Demo hanya dapat dibuat pada instalasi kosong. Data lama dipertahankan.');
        }
        $asal = DB::getDefaultConnection();
        $db->transaction(function () use ($nama,$password,$db) {
            $sekolah = AkunService::sekolahPusat($nama);
            $buat = fn($user,$orang,$peran) => AkunService::buat(['nama'=>$orang,'peran'=>$peran,
                'username'=>'contoh.'.$user,'password'=>$password,'nama_sekolah'=>$nama],$sekolah);
            $buat('operator','Operator Demo','Operator Sekolah');
            $buat('kepsek','Kepala Sekolah Demo','Kepala Sekolah');
            $ina = $buat('ina','Bu Ina','Guru Mapel');
            for ($k=1;$k<=6;$k++) {
                foreach (['A','B','C'] as $huruf) {
                    $kode = $k.$huruf;
                    $wali = $buat('wali'.strtolower($kode),'Wali '.$kode,'Wali Kelas');
                    AkunDb::pakai($wali);
                    GerbangController::siapkanKelas(1,$k);
                    DB::table('kelas')->where('tingkat',$k)->update(['rombel'=>$huruf,'guru'=>'Wali '.$kode]);
                    $mid = DB::table('mapel')->insertGetId(['sekolah_id'=>1,'kelas'=>$k,
                        'nama'=>$k<=3 ? 'IPA' : 'Biologi','kktp'=>70]);
                    $tp = DB::table('tp')->insertGetId(['mapel_id'=>$mid,'nama'=>'Mengenali ciri makhluk hidup',
                        'jenis'=>'F','kode'=>'TP1','urut'=>1]);
                    foreach (['Alya','Bagas','Citra','Dian'] as $i=>$anak) {
                        $sid = DB::table('siswa')->insertGetId(['nama'=>$anak.' Demo '.$kode,'kelas'=>$k,'sekolah_id'=>1,'agama'=>'Islam']);
                        if ($i < ($k+ord($huruf))%5) DB::table('nilai')->insert(['tp_id'=>$tp,'siswa_id'=>$sid,'nilai'=>80+$i]);
                    }
                    if ($k!==4) $db->table('tugas_mengajar')->insert(['guru_id'=>$ina,'wali_id'=>$wali,'kelas'=>$k,'mapel_id'=>$mid]);
                    if ($kode==='1A') $waliA=$wali;
                    if ($kode==='4A') $db->table('tugas_mengajar')->insert(['guru_id'=>$waliA,'wali_id'=>$wali,'kelas'=>$k,'mapel_id'=>$mid]);
                }
            }
        });
        DB::setDefaultConnection($asal);
        $this->command->info('Akun contoh.operator, contoh.ina, contoh.kepsek, contoh.wali1a sampai contoh.wali6c');
        $this->command->line('Kata sandi khusus demo lokal: '.$password);
    }
}
