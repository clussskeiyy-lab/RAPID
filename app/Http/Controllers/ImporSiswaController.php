<?php
namespace App\Http\Controllers;

use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImporSiswaController extends Controller
{
    private const KOLOM = ['nis','nisn','nama','panggilan','tempat_lahir','jk','agama','pendidikan_sebelumnya','alamat','ayah','ibu','kerja_ayah','kerja_ibu','ortu_jalan','ortu_kel','ortu_kec','ortu_kab','ortu_prov','wali_nama','wali_kerja','wali_alamat','tgl_lahir'];

    public function templat()
    {
        return response()->download(public_path('Templat_Siswa_RAPID.xlsx'));
    }

    private function konteks(): array
    {
        return [session('akun_id'),session('kelola_akun_id'),sid(),kls(),DB::connection()->getDatabaseName(),sekolah()['rombel']];
    }

    private function tanggal(string $s): ?string
    {
        if ($s==='') return null;
        if (ctype_digit($s) && (int)$s>0 && (int)$s<100000)
            return gmdate('Y-m-d',((int)$s-25569)*86400);
        foreach (['!Y-m-d','!d/m/Y','!d-m-Y','!d.m.Y'] as $format) {
            $d = \DateTimeImmutable::createFromFormat($format,$s);
            if ($d && \DateTimeImmutable::getLastErrors()===false) return $d->format('Y-m-d');
        }
        return null;
    }

    private function baca(string $path): array
    {
        try {
            $rows = Xlsx::baca($path,'IDENTITAS SISWA',true);
        } catch (\RuntimeException $e) {
            if (!str_contains($e->getMessage(),'tidak ditemukan pada workbook')) throw $e;
            $rows = Xlsx::baca($path,null,true);
        }
        $asal = strtoupper(trim($rows[7][1] ?? ''))==='NIS' && strtoupper(trim($rows[7][3] ?? ''))==='NAMA';
        $index = [];
        if ($asal) {
            $index = array_combine(array_slice(self::KOLOM,0,21),range(1,21));
        } else {
            foreach ($rows[0] ?? [] as $i=>$judul) {
                $key = strtolower(trim(preg_replace('/[^a-z0-9]+/i','_',trim((string)$judul)),'_'));
                $key = ['nama_lengkap'=>'nama','nama_siswa'=>'nama','jenis_kelamin'=>'jk','tanggal_lahir'=>'tgl_lahir','nama_panggilan'=>'panggilan'][$key] ?? $key;
                if (in_array($key,self::KOLOM,true)) $index[$key]=$i;
            }
        }
        if (!isset($index['nama'],$index['jk']) || (!isset($index['nis']) && !isset($index['nisn'])))
            throw new \RuntimeException('Kolom tidak sesuai. Gunakan templat RAPID atau lembar IDENTITAS SISWA.');
        $data=[];
        foreach ($rows as $i=>$row) {
            if ($i < ($asal ? 8 : 1)) continue;
            $r = array_fill_keys(self::KOLOM,'');
            foreach ($index as $key=>$col) $r[$key]=trim((string)($row[$col] ?? ''));
            if ($r['nama']==='' && $r['nis']==='' && $r['nisn']==='') continue;
            if ($asal && preg_match('~^(.+?)[,/ ]+([0-9]{1,2}[./-][0-9]{1,2}[./-][0-9]{4})$~u',$r['tempat_lahir'],$m)) {
                $r['tempat_lahir']=trim($m[1]); $r['tgl_lahir']=$m[2];
            }
            $r['jk']=match(strtolower($r['jk'])) {'l','laki-laki','laki laki'=>'L','p','perempuan'=>'P',default=>''};
            $r['agama']=ucfirst(strtolower($r['agama']));
            if ($r['agama']==='Buddha') $r['agama']='Budha';
            if (isset($index['nisn']) && preg_match('/^\d{9}$/D',$r['nisn']) && is_numeric($row[$index['nisn']] ?? null) && !is_string($row[$index['nisn']])) $r['nisn']='0'.$r['nisn'];
            $data[$i+1]=$r;
            if (count($data)>500) throw new \RuntimeException('Maksimal 500 siswa per unggahan.');
        }
        if (!$data) throw new \RuntimeException('Tidak ada data siswa yang dapat dibaca.');
        return $data;
    }

    private function periksa(array $data): array
    {
        $ada = ['nis'=>[],'nisn'=>[]];
        foreach (\App\Services\AlurRapor::akunSekolah() as $w) {
            if (!\App\Support\AkunDb::ada($w->id)) continue;
            $db=\App\Support\AkunDb::sambung($w->id,'cek_impor_siswa');
            foreach ($db->table('siswa')->get(['nis','nisn']) as $s) foreach (['nis','nisn'] as $k) if (trim((string)$s->$k)!=='') $ada[$k][trim($s->$k)]=true;
        }
        $siap=[]; $galat=[];
        foreach ($data as $n=>$r) {
            $masalah=[];
            if (!$r['nama']) $masalah[]='Nama kosong';
            if (!$r['jk']) $masalah[]='Isi L atau P';
            if ($r['nis']==='' && $r['nisn']==='') $masalah[]='Isi NIS atau NISN';
            if ($r['nisn']!=='' && !preg_match('/^\d{10}$/D',$r['nisn'])) $masalah[]='NISN harus 10 angka';
            if ($r['agama']!=='' && !in_array($r['agama'],['Islam','Kristen','Katolik','Hindu','Budha','Konghucu'],true)) $masalah[]='Periksa agama';
            if ($r['tgl_lahir']!==null && $r['tgl_lahir']!=='' && !$this->tanggal($r['tgl_lahir'])) $masalah[]='Periksa tanggal lahir';
            if (max(array_map(fn($v)=>mb_strlen((string)$v),$r))>500) $masalah[]='Isi kolom terlalu panjang';
            foreach (['nis','nisn'] as $k) if (isset($ada[$k][$r[$k]])) $masalah[]=strtoupper($k).' duplikat';
            if ($masalah) { $galat[$n]=implode(', ',$masalah); continue; }
            foreach (['nis','nisn'] as $k) if ($r[$k]!=='') $ada[$k][$r[$k]]=true;
            $r['tgl_lahir']=$this->tanggal($r['tgl_lahir'] ?? '');
            $siap[$n]=$r;
        }
        return [$siap,$galat];
    }

    public function tinjau(Request $request)
    {
        $request->validate(['berkas'=>'required|file|extensions:xlsx,xlsm|max:12288']);
        try { $data=$this->baca($request->file('berkas')->getRealPath()); }
        catch (\RuntimeException $e) { return back()->withErrors(['berkas'=>$e->getMessage()]); }
        [$siap,$galat]=$this->periksa($data);
        $token=bin2hex(random_bytes(16));
        session(['impor_siswa'=>[$token,$this->konteks(),$siap,time()+1200]]);
        return view('siswa.tinjau',compact('data','siap','galat','token'));
    }

    public function simpan(Request $request)
    {
        [$token,$konteks,$data,$batas]=session('impor_siswa',[null,null,[],0]);
        if (!$data || $token!==$request->input('token') || $konteks!==$this->konteks() || time()>$batas)
            return redirect('/siswa')->with('galat','Pratinjau kedaluwarsa atau kelas berubah. Unggah ulang.');
        DB::transaction(function () use ($data) {
            [$siap,$galat]=$this->periksa($data);
            if ($galat) throw ValidationException::withMessages(['berkas'=>'Data telah berubah. Unggah ulang untuk memeriksa duplikat.']);
            foreach ($siap as $r) DB::table('siswa')->insert($r+['kelas'=>kls(),'sekolah_id'=>sid()]);
        });
        session()->forget('impor_siswa');
        return redirect('/siswa')->with('status',count($data).' siswa berhasil ditambahkan.');
    }
}
