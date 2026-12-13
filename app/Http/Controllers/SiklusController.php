<?php
namespace App\Http\Controllers;
use App\Services\{AkunService,AlurRapor,Penugasan,PeriodeAkun};
use App\Support\{AkunDb,Audit};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class SiklusController extends Controller {
 private function operator(){abort_unless(peranAktor()==='Operator Sekolah'&&!session('kelola_akun_id'),403);return AkunService::operatorDari((int)session('akun_id'));}
 private function gagal($s){throw ValidationException::withMessages(['siklus'=>$s]);}
 public function index(){
  $this->operator();$sk=sekolah();$periode=Penugasan::periode($sk);$kelas=AlurRapor::kelasSekolah();$status=[];$lulus=[];$murid=[];
  foreach($kelas as $key=>$k){$status[$key]=AlurRapor::status($k['wali'],$k['kelas'],$periode);$db=AkunDb::sambung($k['wali'],'siklus');$murid[$key]=$db->table('siswa')->where('kelas',$k['kelas'])->where('status_siswa','aktif')->orderBy('nama')->get(['id','nama','naik']);if($k['kelas']===6){$db=AkunDb::sambung($k['wali'],'siklus');$lulus[$key]=$db->table('siswa')->where('kelas',6)->where('status_siswa','aktif')->where('naik','Ya')->orderBy('nama')->get(['id','nama']);}}
  return view('alur.siklus',compact('sk','periode','kelas','status','lulus','murid'));
 }
 public function lulus(Request $r){
  $this->operator();$d=$r->validate(['target'=>'required|string','konfirmasi'=>'accepted']);$kelas=AlurRapor::kelasSekolah();$k=$kelas[$d['target']]??null;
  abort_unless($k && $k['kelas']===6 && (int)sekolah()['semester']===2,422);
  abort_unless(AlurRapor::status($k['wali'],6,Penugasan::periode(sekolah()))==='final',423,'Rapor harus final sebelum kelulusan.');
  $db=AkunDb::sambung($k['wali'],'siklus');$n=$db->transaction(fn()=>$db->table('siswa')->where('kelas',6)->where('status_siswa','aktif')->where('naik','Ya')->update(['status_siswa'=>'lulus']));
  Audit::catat('Kelulusan massal',"$n siswa kelas 6 akun #{$k['wali']} masuk arsip alumni");return back()->with('status',"$n siswa lulus dan masuk arsip alumni.");
 }
 public function lanjut(Request $r){
  $op=$this->operator();$d=$r->validate(['periode'=>'required|string','konfirmasi'=>'accepted','salin_kurikulum'=>'sometimes|boolean','tujuan'=>'sometimes|array','tujuan.*'=>'nullable|string','mutasi'=>'sometimes|array','mutasi.*'=>'array','mutasi.*.*'=>'nullable|string']);$sk=sekolah();$asal=Penugasan::periode($sk);if($d['periode']!==$asal)$this->gagal('Periode berubah; buka ulang halaman.');
  $tahunBaru=(int)$sk['semester']===2;
  if(!preg_match('/^(\d{4})\/(\d{4})$/D',(string)$sk['tahun'],$m)||(int)$m[2]!== (int)$m[1]+1)$this->gagal('Tahun ajaran harus berformat 2026/2027.');
  $profil=array_intersect_key($sk,array_flip(['nama','instansi','nss','npsn','alamat','kode_pos','telp','kelurahan','kecamatan','kabupaten','provinsi','website','email','koordinator','kepsek','nip_kepsek','tahun','semester','tempat_rapor','tgl_rapor','faks','kab_jenis','logo_kabupaten','logo_sekolah','ttd_kepsek']));
  $profil['semester']=$tahunBaru?1:2;if($tahunBaru)$profil['tahun']=((int)$m[1]+1).'/'.((int)$m[2]+1);$profil['tgl_rapor']=null;$tujuan=Penugasan::periode($profil);
  $pusat=AkunService::pusat();$kelas=AlurRapor::kelasSekolah();$paket=[];$identitas=[];
  foreach($kelas as $key=>$k){if(!$k['jumlah'])continue;
   if(AlurRapor::status($k['wali'],$k['kelas'],$asal)!=='final')$this->gagal('Finalisasi dahulu kelas '.$k['kelas'].$k['rombel'].' ('.$k['nama'].').');
   $db=AkunDb::sambung($k['wali'],'siklus');$siswa=$db->table('siswa')->where('kelas',$k['kelas'])->where('status_siswa','aktif')->get();
   foreach($siswa as $s){
    if($tahunBaru && !in_array($s->naik,['Ya','Tidak'],true))$this->gagal('Keputusan kenaikan/kelulusan belum lengkap.');
    if($tahunBaru && $k['kelas']===6 && $s->naik==='Ya')$this->gagal('Proses kelulusan massal kelas 6 terlebih dahulu.');
    $dest=$key;if($tahunBaru && $s->naik==='Ya' && $k['kelas']<6)$dest=$d['tujuan'][$key]??'';
    $tingkat=$tahunBaru && $s->naik==='Ya' ? $k['kelas']+1 : $k['kelas'];
    if(!empty($d['mutasi'][$key][$s->id]))$dest=$d['mutasi'][$key][$s->id];
    $t=$kelas[$dest]??null;if(!$t||!$t['aktif']||$t['kelas']!==$tingkat)$this->gagal('Tentukan rombel tujuan aktif yang sesuai untuk '.$k['nama'].' kelas '.$k['kelas'].'.');
    {$v=(array)$s;unset($v['id']);$v['kelas']=$t['kelas'];$v['status_siswa']='aktif';foreach(['sakit','izin','alpa'] as $f)$v[$f]=0;foreach(['catatan','naik','ekskul','ekskul_desk','ekskul_json'] as $f)$v[$f]=null;
      $nisn=trim((string)$s->nisn);$nis=trim((string)$s->nis);foreach(array_filter(['nisn'=>$nisn,'nis'=>$nis],fn($x)=>$x!==''&&$x!=='0') as $jenis=>$nomor){$ik=$jenis.':'.$nomor;if(isset($identitas[$ik]))$this->gagal('Nomor siswa ganda: '.$jenis.' '.$nomor.'. Perbaiki sebelum kenaikan.');$identitas[$ik]=1;}
      $paket[$t['wali']][]=$v;
    }
   }
  }
  $ids=$pusat->table('akun')->where('sekolah_pusat_id',$op->sekolah_pusat_id)->pluck('id');
  if($pusat->table('periode_akun')->whereIn('akun_id',$ids)->where('periode',$tujuan)->exists())$this->gagal('Periode tujuan sudah ada. Tidak akan menimpa arsip.');
  // Hanya referensi periode baru yang dikomit; arsip lama tidak dihapus. Jika gagal, berkas baru yang belum terdaftar dibersihkan.
  $sebelum=glob(database_path('akun/akun-*.sqlite'))?:[];
  try{$pusat->transaction(function()use($pusat,$ids,$asal,$tujuan,$tahunBaru,$paket,$op,$profil,$d){
   $tugas=$pusat->table('tugas_mengajar')->whereIn('guru_id',$ids);
   foreach((clone $tugas)->distinct()->pluck('guru_id') as $guru)Penugasan::arsip($op->sekolah_pusat_id,$guru,$asal);
   foreach($ids as $id)PeriodeAkun::pindah($id,$asal,$tujuan,true);
   foreach($paket as $id=>$baris){$db=AkunDb::sambung($id,'siklus_baru');$sid=$db->table('sekolah')->value('id');$db->transaction(function()use($db,$sid,$baris){foreach($baris as $v){$v['sekolah_id']=$sid;$db->table('siswa')->insert($v);}});}
   if(!empty($d['salin_kurikulum'])) \App\Services\SalinKurikulum::periode($pusat,(int)$op->sekolah_pusat_id,$asal,$tujuan);
   // Penugasan tetap melekat pada rombel/mapel yang sama; IDs mapel tidak berubah pada salinan semester.
   $pusat->table('sekolah_pusat')->where('id',$op->sekolah_pusat_id)->update(['profil_bersama'=>json_encode($profil,JSON_THROW_ON_ERROR)]);
  });}catch(\Throwable $e){DB::purge('siklus_baru');DB::purge('periode_sumber');DB::purge('periode_baru');foreach(array_diff(glob(database_path('akun/akun-*.sqlite'))?:[],$sebelum) as $f)@unlink($f);throw $e;}
  session(['periode_aktif'=>$tujuan]);Audit::catat('Pergantian periode',"$asal → $tujuan");return redirect('/operator/siklus')->with('status','Periode baru berhasil dibuka. Arsip nilai lama tetap tersimpan.');
 }
}
