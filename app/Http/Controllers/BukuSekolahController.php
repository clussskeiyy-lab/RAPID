<?php
namespace App\Http\Controllers;
use App\Services\{AlurRapor,ArsipRapor,AkunService,Penugasan};
use App\Support\AkunDb;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
class BukuSekolahController extends Controller {
 public function index(Request $r){
  abort_unless(AkunService::operatorDari((int)session('akun_id'))&&!session('kelola_akun_id'),403);
  $periode=Penugasan::periode(sekolah());$pusat=AkunService::pusat();$daftar=[];$q=trim((string)$r->query('q',''));$filter=$r->query('status','semua');
  foreach(AlurRapor::akunSekolah() as $w){
   if(!AkunDb::ada($w->id))continue;
   $list=$pusat->table('periode_akun')->where('akun_id',$w->id)->get();
   $files=$list->map(fn($p)=>['periode'=>$p->periode,'aktif'=>(bool)$p->aktif,'file'=>database_path('akun/akun-'.$w->id.($p->kode?'-'.$p->kode:'').'.sqlite')])->all();
   if(!$list->count())$files[]=['periode'=>$periode,'aktif'=>true,'file'=>AkunDb::path($w->id)];
   foreach($files as $p){if(!is_file($p['file']))continue;
    config(['database.connections.buku_sekolah'=>['driver'=>'sqlite','database'=>$p['file'],'prefix'=>'','foreign_key_constraints'=>false]]);DB::purge('buku_sekolah');$db=DB::connection('buku_sekolah');
    // Baca arsip tanpa migrasi atau perubahan isi. Nomor lama yang tidak unik tidak digabung otomatis.
    $cols=array_column($db->select('PRAGMA table_info(siswa)'),'name');if(!$cols)continue;
    $rombel=$db->table('kelas')->pluck('rombel','tingkat');
    foreach($db->table('siswa')->get() as $s){$row=(array)$s;$uid=$row['rapid_id']??'';$key=$uid?:'lama-'.$w->id.'-'.$s->id;
     $row+=['status_siswa'=>'aktif'];$row['wali']=$w->id;$row['wali_nama']=$w->nama;$row['periode']=$p['periode'];$row['aktif_periode']=$p['aktif'];$row['rombel']=$rombel[$s->kelas]??'';
     $daftar[$key][]=$row;
    }
   }
  }
  $profil=[];foreach($daftar as $key=>$rows){usort($rows,fn($a,$b)=>strcmp(str_replace(['Ganjil','Genap'],['1','2'],$b['periode']),str_replace(['Ganjil','Genap'],['1','2'],$a['periode'])) ?: ($b['aktif_periode']<=>$a['aktif_periode']));$latest=$rows[0];
   if($q!==''&&stripos($latest['nama'].' '.$latest['nis'].' '.$latest['nisn'],$q)===false)continue;
   $status=$latest['status_siswa'];if($status==='aktif'&&!$latest['aktif_periode'])$status='riwayat';
   if($filter!=='semua'&&$filter!==$status)continue;$profil[]=['s'=>$latest,'status'=>$status,'riwayat'=>$rows];
  }usort($profil,fn($a,$b)=>strcmp($a['s']['nama'],$b['s']['nama']));
  $tanpaNis=0;$tanpaNisn=0;foreach($profil as $p)if($p['status']==='aktif'){if(trim((string)$p['s']['nis'])==='')$tanpaNis++;if(trim((string)$p['s']['nisn'])==='')$tanpaNisn++;}
  return view('alur.buku',compact('profil','q','filter','tanpaNis','tanpaNisn'));
 }
}
