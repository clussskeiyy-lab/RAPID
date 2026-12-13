<?php
namespace App\Services;
use App\Support\AkunDb;
use Illuminate\Support\Facades\DB;
final class AlurRapor {
 public static function status(int $wali,int $kelas,string $periode): string {
  return AkunService::pusat()->table('finalisasi_rapor')->where(compact('kelas','periode')+['wali_id'=>$wali])->value('status') ?? 'draf';
 }
 public static function kunci(int $wali,int $kelas): void {
  abort_unless(self::status($wali,$kelas,Penugasan::periode(sekolah()))==='draf',423,'Rapor sedang diperiksa atau sudah final. Minta operator membuka kembali dengan alasan.');
 }
 public static function simpan(int $wali,int $kelas,string $status,?string $catatan=null): void {
  $periode=Penugasan::periode(sekolah());
  AkunService::pusat()->table('finalisasi_rapor')->updateOrInsert(['wali_id'=>$wali,'kelas'=>$kelas,'periode'=>$periode],['status'=>$status,'catatan'=>$catatan,'aktor'=>session('akun_id'),'waktu'=>now()]);
  \App\Support\Audit::catat('Finalisasi rapor',"Wali #$wali kelas $kelas $periode: $status ".($catatan??''));
 }
 public static function akunSekolah(): array {
  return AkunService::pusat()->table('akun')->where('sekolah_pusat_id',akun()['sekolah_pusat_id'])->where('peran','Wali Kelas')->orderBy('nama')->get(['id','nama','aktif'])->all();
 }
 public static function kelasSekolah(): array {
  $hasil=[];
  foreach(self::akunSekolah() as $w) {
   if(!AkunDb::ada($w->id)) continue;
   $db=AkunDb::sambung($w->id,'alur');
   foreach($db->table('kelas')->orderBy('tingkat')->get() as $k) {
    $jumlah=$db->table('siswa')->where('kelas',$k->tingkat)->where('status_siswa','aktif')->count();
    if(!$jumlah && !trim((string)$k->rombel)) continue;
    $hasil[$w->id.'/'.$k->tingkat]=['wali'=>$w->id,'nama'=>$w->nama,'aktif'=>$w->aktif,'kelas'=>$k->tingkat,'rombel'=>$k->rombel,'jumlah'=>$jumlah];
   }
  }
  return $hasil;
 }
}
