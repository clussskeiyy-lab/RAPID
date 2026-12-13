<?php
namespace App\Http\Controllers;
use App\Services\{AkunService,AlurRapor,Penugasan,ArsipRapor};
use App\Support\AkunDb;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AlurController extends Controller {
 public function index() {
  $periode=Penugasan::periode(sekolah());$aktor=peranAktor();abort_unless(in_array($aktor,['Wali Kelas','Operator Sekolah','Kepala Sekolah'])&&!session('kelola_akun_id'),403);
  $kelas= $aktor==='Wali Kelas' ? array_filter(AlurRapor::kelasSekolah(),fn($k)=>$k['wali']==session('akun_id') && $k['kelas']==kls()) : AlurRapor::kelasSekolah();
  $status=[];foreach($kelas as $key=>$k)$status[$key]=AlurRapor::status($k['wali'],$k['kelas'],$periode);
  $tugas=$aktor==='Wali Kelas' ? Penugasan::untukKelas((int)session('akun_id'),kls(),$periode) : collect();
  $siapTugas=$tugas->every(fn($t)=>$t->diserahkan && $t->jumlah_aktif>0 && $t->dinilai_aktif===$t->jumlah_aktif);
  return view('alur.finalisasi',compact('kelas','status','periode','aktor','tugas','siapTugas'));
 }
 public function simpan(Request $r) {
  $d=$r->validate(['target'=>'required|string','periode'=>'required|string','aksi'=>'required|in:kirim,setuju,kembali','alasan'=>'nullable|string|max:500']);
  $kelas=AlurRapor::kelasSekolah();abort_unless(isset($kelas[$d['target']]),404);$k=$kelas[$d['target']];
  $aktor=peranAktor();$periode=Penugasan::periode(sekolah());$status=AlurRapor::status($k['wali'],$k['kelas'],$periode);
  abort_unless($d['periode']===$periode,409,'Periode berubah. Muat ulang halaman.');
  if($d['aksi']==='kirim') {
   abort_unless($aktor==='Wali Kelas' && !session('kelola_akun_id') && $k['wali']==session('akun_id') && $k['kelas']==kls() && $status==='draf',403);
   Penugasan::bukaKelas($k['wali'],$k['kelas']);
   $tugas=Penugasan::untukKelas((int)$k['wali'],(int)$k['kelas'],$periode);
   $belum=$tugas->filter(fn($t)=>!$t->diserahkan || !$t->jumlah_aktif || $t->dinilai_aktif!==$t->jumlah_aktif);
   if($belum->isNotEmpty()) return back()->withErrors(['nilai'=>'Penyerahan nilai belum lengkap: '.$belum->pluck('mapel')->implode(', ').'. Kembalikan penyerahan jika daftar siswa berubah.']);
   $rekap=rekapKelas(false,true);$kurang=0;
   foreach($rekap['rows'] as $row){foreach($rekap['mapel'] as $i=>$m){if(!in_array($m['kelompok']??'', ['seni','mulok'],true) && ($row['na'][$i]??null)===null)$kurang++;}}
   if(!$rekap['rows'] || !$rekap['mapel'] || $kurang) return back()->withErrors(['nilai'=>"Belum lengkap: $kurang nilai mata pelajaran wajib kosong. Pastikan siswa dan mapel tersedia."]);
   if((int)sekolah()['semester']===2 && DB::table('siswa')->where('kelas',kls())->where('status_siswa','aktif')->where(fn($q)=>$q->whereNull('naik')->orWhereNotIn('naik',['Ya','Tidak']))->exists())return back()->withErrors(['nilai'=>'Isi keputusan kenaikan/kelulusan semua siswa terlebih dahulu.']);
   AlurRapor::simpan($k['wali'],$k['kelas'],'diajukan');
  } elseif($d['aksi']==='setuju') {
   abort_unless($aktor==='Kepala Sekolah' && !session('kelola_akun_id') && $status==='diajukan',403);
   AlurRapor::simpan($k['wali'],$k['kelas'],'final');
  } else {
   abort_unless(!session('kelola_akun_id') && (($aktor==='Kepala Sekolah' && $status==='diajukan') || ($aktor==='Operator Sekolah' && in_array($status,['diajukan','final']))),403);
   if(!trim($d['alasan']??''))return back()->withErrors(['alasan'=>'Alasan wajib diisi.']);
   AlurRapor::simpan($k['wali'],$k['kelas'],'draf',$d['alasan']);
  }
  return redirect('/finalisasi')->with('status','Status rapor diperbarui.');
 }
}
