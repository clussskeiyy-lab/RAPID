<?php
namespace App\Http\Controllers;
use App\Services\AkunService;
use App\Support\Cadangan;
use Illuminate\Http\Request;
class CadanganController extends Controller {
 private function akses(){abort_unless(AkunService::operatorDari((int)session('akun_id'))&&!session('kelola_akun_id'),403);abort_unless(AkunService::pusat()->table('sekolah_pusat')->count()===1,403,'Cadangan seluruh instalasi hanya dapat diakses dari terminal administrator untuk instalasi multi-sekolah.');}
 public function index(){ $this->akses();$files=glob(Cadangan::dir().'/cadangan-*.zip')?:[];rsort($files);return view('alur.cadangan',compact('files')); }
 public function buat(){ $this->akses();if(!class_exists(\ZipArchive::class)||!in_array('sqlite',\PDO::getAvailableDrivers(),true))return back()->withErrors(['cadangan'=>'Aktifkan ekstensi PHP zip dan pdo_sqlite, lalu jalankan ulang server.']);try{Cadangan::buat();}catch(\Throwable $e){report($e);return back()->withErrors(['cadangan'=>'Cadangan gagal dibuat. Periksa ruang penyimpanan dan izin folder storage.']);}return back()->with('status','Cadangan dibuat. Unduh dan simpan di tempat aman.'); }
 public function unduh($file){$this->akses();abort_unless(preg_match('/^cadangan-[0-9-]+\.zip$/D',$file),404);$path=Cadangan::dir().'/'.$file;abort_unless(is_file($path),404);return response()->download($path);}
}
