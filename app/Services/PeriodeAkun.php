<?php

namespace App\Services;

use App\Support\AkunDb;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PeriodeAkun
{
    // Dipanggil di dalam transaksi pusat. File lama tidak pernah dikosongkan.
    public static function pindah(int $id, string $asal, string $tujuan, bool $tahunBaru): void
    {
        $db = AkunService::pusat();
        $peta = $db->table('periode_akun')->where('akun_id',$id);
        if (!AkunDb::ada($id)) throw new RuntimeException("Database akun $id tidak tersedia.");
        $sumber = AkunDb::path($id);
        AkunDb::sambung($id, 'periode_sumber');
        $profil = $db->table('akun as a')->join('sekolah_pusat as s','s.id','=','a.sekolah_pusat_id')->where('a.id',$id)->value('s.profil_bersama');
        $isi = array_intersect_key(json_decode($profil ?? '{}',true) ?: [], array_flip(['nama','instansi','nss','npsn','alamat','kode_pos','telp','kelurahan','kecamatan','kabupaten','provinsi','website','email','koordinator','kepsek','nip_kepsek','tahun','semester','tempat_rapor','tgl_rapor','faks','kab_jenis','logo_kabupaten','logo_sekolah','ttd_kepsek']));
        $isi += ['logo_kabupaten'=>null, 'logo_sekolah'=>null, 'ttd_kepsek'=>null];
        if ($isi) \Illuminate\Support\Facades\DB::connection('periode_sumber')->table('sekolah')->update($isi);
        if (!(clone $peta)->exists()) {
            $db->table('periode_akun')->insert(['akun_id'=>$id,'periode'=>$asal,'kode'=>'','aktif'=>1]);
        }
        $target = (clone $peta)->where('periode',$tujuan)->first();
        if (!$target) {
            $kode = bin2hex(random_bytes(10));
            $file = database_path("akun/akun-$id-$kode.sqlite");
            DB::connection('periode_sumber')->statement('VACUUM INTO ?',[$file]);
            config(['database.connections.periode_baru'=>['driver'=>'sqlite','database'=>$file,'prefix'=>'','foreign_key_constraints'=>false]]);
            DB::purge('periode_baru');
            $baru=DB::connection('periode_baru');
            $baru->beginTransaction();
            foreach (['nilai','sas','p5_nilai','p5_catatan'] as $table) {
                $baru->unprepared("DELETE FROM $table");
            }
            if ($tahunBaru) {
                $baru->unprepared('DELETE FROM siswa');
            } else {
                $baru->unprepared("DELETE FROM siswa WHERE status_siswa <> 'aktif'");
                $baru->unprepared('UPDATE siswa SET sakit=0, izin=0, alpa=0, catatan=NULL, naik=NULL, ekskul=NULL, ekskul_desk=NULL, ekskul_json=NULL');
            }
            [$tahun,$semester]=explode(' · ',$tujuan,2);
            $baru->table('sekolah')->update(['tahun'=>$tahun,'semester'=>$semester==='Genap'?2:1,'tgl_rapor'=>null]);
            $baru->commit();
            DB::purge('periode_baru');
            $db->table('periode_akun')->insert(['akun_id'=>$id,'periode'=>$tujuan,'kode'=>$kode,'aktif'=>0]);
        } else {
            $akhiran = $target->kode ? '-'.$target->kode : '';
            if (!is_file(database_path("akun/akun-$id$akhiran.sqlite"))) {
                throw new RuntimeException("Arsip periode akun $id tidak tersedia.");
            }
        }
        (clone $peta)->update(['aktif'=>0]);
        (clone $peta)->where('periode',$tujuan)->update(['aktif'=>1]);
    }
}
