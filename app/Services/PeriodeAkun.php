<?php

namespace App\Services;

use App\Support\AkunDb;
use PDO;
use RuntimeException;

final class PeriodeAkun
{
    // Dipanggil di dalam transaksi pusat. File lama tidak pernah dikosongkan.
    public static function pindah(int $id, string $asal, string $tujuan, bool $tahunBaru, array $profilLama = []): void
    {
        $db = AkunService::pusat();
        $peta = $db->table('periode_akun')->where('akun_id',$id);
        if (!AkunDb::ada($id)) throw new RuntimeException("Database akun $id tidak tersedia.");
        $sumber = AkunDb::path($id);
        $lama = AkunDb::sambung($id, 'periode_lama');
        $kolom = $lama->getSchemaBuilder()->getColumnListing('sekolah');
        $bersama = ['nama','instansi','nss','npsn','alamat','kode_pos','telp','kelurahan','kecamatan','kabupaten','provinsi','website','email','koordinator','kepsek','nip_kepsek','tahun','semester','tempat_rapor','faks','tgl_rapor','kab_jenis'];
        $snapshot = array_intersect_key($profilLama, array_flip(array_intersect($kolom,$bersama)));
        unset($snapshot['id'], $snapshot['kelas'], $snapshot['guru'], $snapshot['nip_guru']);
        if ($snapshot) $lama->table('sekolah')->update($snapshot);
        if (str_ends_with($asal, ' · Genap') && $tahunBaru) {
            $lama->table('siswa')->where('kelas',6)->where('naik','Ya')->where('status_siswa','aktif')->update(['status_siswa'=>'lulus']);
        }
        \Illuminate\Support\Facades\DB::purge('periode_lama');
        if (!(clone $peta)->exists()) {
            $db->table('periode_akun')->insert(['akun_id'=>$id,'periode'=>$asal,'kode'=>'','aktif'=>1]);
        }
        $target = (clone $peta)->where('periode',$tujuan)->first();
        if (!$target) {
            $kode = bin2hex(random_bytes(10));
            $file = database_path("akun/akun-$id-$kode.sqlite");
            $src = new PDO('sqlite:'.$sumber);
            $src->exec('VACUUM INTO '.$src->quote($file));
            $baru = new PDO('sqlite:'.$file);
            $baru->beginTransaction();
            foreach (['nilai','sas','p5_nilai','p5_catatan'] as $table) {
                $baru->exec("DELETE FROM $table");
            }
            // Siswa yang sudah lulus/tidak aktif tetap berada di database periode asal.
            if ($tahunBaru) {
                $baru->exec('DELETE FROM siswa');
            } else {
                $baru->exec("DELETE FROM siswa WHERE status_siswa != 'aktif'");
                $baru->exec('UPDATE siswa SET sakit=0, izin=0, alpa=0, catatan=NULL, naik=NULL, ekskul=NULL, ekskul_desk=NULL, ekskul_json=NULL');
            }
            [$tahun, $label] = explode(' · ', $tujuan, 2);
            $stmt = $baru->prepare('UPDATE sekolah SET tahun=?, semester=?');
            $stmt->execute([$tahun, $label === 'Genap' ? 2 : 1]);
            $baru->commit();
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
