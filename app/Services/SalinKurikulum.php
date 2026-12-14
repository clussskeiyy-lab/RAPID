<?php
namespace App\Services;

/** Menyalin referensi, bukan memindahkan riwayat yang telah digunakan dalam rapor. */
final class SalinKurikulum {
 public static function periode($db,int $sekolah,string $asal,string $tujuan): void {
  $lama=$db->table('kurikulum_versi')->where(['sekolah_id'=>$sekolah,'periode'=>$asal,'status'=>'aktif'])->latest('id')->first();
  if(!$lama)return;
  if($db->table('kurikulum_versi')->where(['sekolah_id'=>$sekolah,'periode'=>$tujuan])->exists())return;
  $aktor=(int)session('akun_id');
  $baru=$db->table('kurikulum_versi')->insertGetId(['sekolah_id'=>$sekolah,'periode'=>$tujuan,'nama'=>$lama->nama,'sumber'=>$lama->sumber,'status'=>'draf','aktor'=>$aktor,'waktu'=>now()]);
  foreach($db->table('kurikulum_cp')->where(['kurikulum_id'=>$lama->id,'status'=>'aktif'])->get() as $cp){
   $v=(array)$cp; unset($v['id']); $v['kurikulum_id']=$baru; $v['status']='draf'; $v['aktor']=$aktor; $v['waktu']=now(); $v['pemeriksa']=null; $v['diperiksa']=null;
   $db->table('kurikulum_cp')->insert($v);
  }
  foreach($db->table('rencana_pembelajaran')->where(['sekolah_id'=>$sekolah,'periode'=>$asal])->get() as $r){
   $v=(array)$r; unset($v['id']); $v['periode']=$tujuan; $v['cp_id']=null; $v['aktor']=$aktor; $v['waktu']=now();
   $db->table('rencana_pembelajaran')->insert($v);
  }
 }
}
