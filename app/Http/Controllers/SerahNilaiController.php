<?php
namespace App\Http\Controllers;
use App\Services\{AkunService,AlurRapor,Penugasan};
use Illuminate\Http\Request;
class SerahNilaiController extends Controller {
 public function simpan(Request $r,$id){
  abort_if(session('kelola_akun_id'),403);
  $d=$r->validate(['aksi'=>'required|in:kirim,kembali','periode'=>'required|string']);$t=Penugasan::aktif()->where('t.id',(int)$id)->first();abort_unless($t,404);
  $aktor=(int)session('akun_id');$periode=Penugasan::periode(sekolah());
  abort_unless($d['periode']===$periode,409,'Periode berubah. Muat ulang halaman.');
  if($d['aksi']==='kirim'){
   abort_unless((int)$t->guru_id===$aktor,403);$t=Penugasan::daftarGuru($aktor)->firstWhere('id',(int)$id);abort_unless($t,404);
   // Semua siswa aktif pada rombel mapel yang ditugaskan harus memiliki nilai akhir. Nol adalah nilai sah.
   if(!$t->jumlah_aktif || $t->dinilai_aktif !== $t->jumlah_aktif) return back()->withErrors(['nilai'=>'Penyerahan ditolak: '.($t->jumlah_aktif-$t->dinilai_aktif).' dari '.$t->jumlah_aktif.' siswa aktif belum memiliki nilai akhir.']);
  }else abort_unless(peranAktor()==='Wali Kelas'&&(int)$t->wali_id===$aktor&& (int)$t->kelas===kls(),403);
  AlurRapor::kunci((int)$t->wali_id,(int)$t->kelas);
  $q=AkunService::pusat()->table('penyerahan_mapel');$key=['tugas_id'=>(int)$id,'periode'=>$periode];
  if($d['aksi']==='kirim')$q->updateOrInsert($key,['waktu'=>now(),'aktor'=>$aktor]);else $q->where($key)->delete();
  \App\Support\Audit::catat('Penyerahan nilai',"Tugas #$id · {$d['aksi']} · $periode");return back()->with('status',$d['aksi']==='kirim'?'Nilai diserahkan kepada wali kelas.':'Nilai dikembalikan untuk diperbaiki.');
 }
}
