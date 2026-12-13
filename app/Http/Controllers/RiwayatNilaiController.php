<?php
namespace App\Http\Controllers;
use App\Services\AkunService;
class RiwayatNilaiController extends Controller {
 public function index(){
  $op=AkunService::operatorDari((int)session('akun_id'));abort_unless($op&&!session('kelola_akun_id'),403);
  $data=AkunService::pusat()->table('riwayat_nilai as r')->leftJoin('akun as a','a.id','=','r.aktor')->leftJoin('akun as w','w.id','=','r.wali_id')->where('r.sekolah_id',$op->sekolah_pusat_id)->select('r.*','a.nama as pengubah','w.nama as wali')->latest('r.id')->paginate(25);
  return view('alur.riwayat',compact('data'));
 }
}
