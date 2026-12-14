<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use App\Services\ArsipRapor;
use App\Services\AkunService;
use App\Support\AkunDb;

class RaporController extends Controller
{
    private function siswaKelas() { return DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls()); }

    // Susun satu rapor lengkap (cover, identitas, nilai, ekskul, kehadiran, keputusan) untuk satu siswa.
    private function paket($s, $sk, $mapel, $rekap)
    {
        $s = (array)$s;
        $item = []; $no = 0; $sudah = [];
        foreach ($mapel as $m) {
            $kel = $m['kelompok'] ?? null;
            if ($kel === 'seni' || $kel === 'mulok') {
                if (isset($sudah[$kel])) continue;
                $sudah[$kel] = true;
                $anak = [];
                foreach ($mapel as $x) if (($x['kelompok'] ?? null) === $kel) {
                    $h = $rekap['hasil'][$s['id']][$x['id']] ?? ['na'=>null,'tinggi'=>null,'rendah'=>null];
                    if ($h['na'] !== null) $anak[] = ['mapel' => $x['nama'], 'kktp' => $x['kktp'], 'na' => $h['na'], 'desk' => deskripsi($s, $h, $x['kktp'], $sk)];
                }
                if (!$anak) continue;
                $item[] = ['tipe' => 'grup', 'no' => ++$no, 'mapel' => $kel === 'seni' ? 'Seni (Pilihan)' : 'Muatan Lokal'];
                foreach ($anak as $k => $a) $item[] = ['tipe' => 'anak', 'huruf' => chr(97 + $k)] + $a;
            } else {
                $h = $rekap['hasil'][$s['id']][$m['id']] ?? ['na'=>null,'tinggi'=>null,'rendah'=>null];
                $item[] = ['tipe' => 'mapel', 'no' => ++$no, 'mapel' => $m['nama'], 'kktp' => $m['kktp'], 'na' => $h['na'], 'desk' => deskripsi($s, $h, $m['kktp'], $sk)];
            }
        }
        $r = collect($rekap['rows'])->firstWhere('id', $s['id']);
        $catatan = catatanAkhir($s['catatan'], $r['rank'] ?? null, count($rekap['rows']), $sk['mode_catatan'] ?? 'saran');
        return ['s' => $s, 'baris' => $item, 'ekskul' => daftarEkskul($s), 'catatan' => $catatan, 'rank' => $r['rank'] ?? null, 'rata' => $r['rata'] ?? null];
    }

    private function konteks(bool $operator = false, bool $arsip = false): array
    {
        $id = ArsipRapor::akun();
        $akunWali = collect();
        if ($operator) {
            $op = AkunService::operatorDari((int)session('akun_id'));
            abort_unless($op, 403);
            $akunWali = AkunService::pusat()->table('akun')->where('sekolah_pusat_id',$op->sekolah_pusat_id)
                ->where('peran','Wali Kelas')->orderBy('nama')->get(['id','nama']);
            $id = (int)request()->query('wali', $akunWali->first()->id ?? 0);
            if (!$id) return ['operator'=>true,'akunWali'=>$akunWali,'wali'=>0,'periodeList'=>[],'periode'=>'','kelas'=>6,'historis'=>false,'status'=>'arsip'];
            abort_unless($akunWali->contains(fn($a)=>(int)$a->id === $id) && AkunDb::ada($id),404);
            AkunDb::pakai($id);
        }
        $list = ArsipRapor::daftar($id);
        $periode = request()->query('periode', array_key_first($list));
        abort_unless(is_string($periode) && isset($list[$periode]),404,'Periode belum tersimpan.');
        ArsipRapor::buka($id,$list,$periode);
        $kelas = ($arsip || $operator) ? request()->query('kelas',$operator ? 6 : kls()) : kls();
        abort_unless(is_scalar($kelas) && in_array((string)$kelas,['1','2','3','4','5','6'],true),422);
        request()->attributes->set('kelas_tugas',(int)$kelas);
        $historis = !$list[$periode]['aktif'];
        $status = request()->query('status_siswa',$arsip && !$historis ? 'arsip' : 'semua');
        if (!in_array($status,['semua','aktif','nonaktif','lulus','arsip'],true)) $status='semua';
        return ['operator'=>$operator,'akunWali'=>$akunWali,'wali'=>$id,'periodeList'=>$list,'periode'=>$periode,'kelas'=>(int)$kelas,'historis'=>$historis,'status'=>$status];
    }

    private function daftarSiswa(array $ctx): array
    {
        if (!$ctx['wali']) return [];
        $q = $this->siswaKelas();
        if ($ctx['status'] === 'arsip') $q->whereIn('status_siswa',['nonaktif','lulus']);
        elseif ($ctx['status'] !== 'semua') $q->where('status_siswa',$ctx['status']);
        return arr($q->orderBy('nama')->get());
    }

    private function tampil(array $siswa, string $judul, array $ctx)
    {
        $ctx['final']=\App\Services\AlurRapor::status($ctx['wali'],$ctx['kelas'],$ctx['periode'])==='final';
        $ctx['cover']=request()->boolean('cover');
        $sk = sekolah(); $rekap = rekapKelas(true); $mapel = $rekap['mapel'];
        $pakets = array_map(fn($s) => $this->paket($s, $sk, $mapel, $rekap), $siswa);
        return view('rapor', ['pakets'=>$pakets,'sk'=>$sk,'judul'=>$judul,'ctx'=>$ctx]);
    }

    public function index()
    {
        $ctx = $this->konteks(false,request()->boolean('arsip'));
        return view('rapor_pilih',['ctx'=>$ctx,'siswa'=>$this->daftarSiswa($ctx),'arsip'=>false]);
    }

    public function arsip()
    {
        $ctx = $this->konteks(false,true);
        return view('rapor_pilih',['ctx'=>$ctx,'siswa'=>$this->daftarSiswa($ctx),'arsip'=>true]);
    }

    public function arsipOperator()
    {
        $ctx = $this->konteks(true,true);
        return view('rapor_pilih',['ctx'=>$ctx,'siswa'=>$this->daftarSiswa($ctx),'arsip'=>true]);
    }

    public function preview()
    {
        return $this->pilihan(false);
    }

    public function previewOperator()
    {
        return $this->pilihan(true);
    }

    private function pilihan(bool $operator)
    {
        $ctx = $this->konteks($operator,$operator || request()->boolean('arsip'));
        $data = request()->validate(['siswa'=>'required|array|min:1|max:500','siswa.*'=>'integer|min:1|distinct']);
        $siswa = $this->siswaKelas()->whereIn('id',$data['siswa'])->orderBy('nama')->get()->all();
        abort_unless(count($siswa)===count($data['siswa']),404,'Siswa tidak ditemukan di kelas dan periode tersebut.');
        return $this->tampil($siswa,'Pratinjau rapor pilihan',$ctx);
    }

    public function show($id)
    {
        $ctx = $this->konteks(false,request()->boolean('arsip'));
        $s = $this->siswaKelas()->where('id',$id)->first();
        abort_unless($s,404);
        return $this->tampil([$s],'Rapor siswa',$ctx);
    }

    public function semua() { return $this->index(); }

    public function leger()
    {
        $ctx = $this->konteks();
        $rekap = rekapKelas($ctx['historis']);
        $mapel = $rekap['mapel']; $rows = $rekap['rows'];
        $jenis = request('jenis');
        if (in_array($jenis,['seni','agama'],true)) {
            $pilihan = array_keys(array_filter($mapel,fn($m)=>$jenis==='seni' ? ($m['kelompok'] ?? '')==='seni' : !empty($m['is_agama'])));
            $mapel = array_map(fn($i)=>$mapel[$i],$pilihan);
            foreach ($rows as &$r) {
                $r['na'] = array_map(fn($i)=>$r['na'][$i],$pilihan);
                $terisi = array_filter($r['na'],fn($v)=>$v!==null);
                $r['total']=array_sum($terisi);
                $r['rata']=rata($terisi);
                $r['rank']=null;
            }
            unset($r);
        }
        usort($rows, fn($a, $b) => ($a['rank'] ?? 999) <=> ($b['rank'] ?? 999) ?: strcmp($a['nama'], $b['nama']));
        return view('leger', ['mapel' => $mapel, 'rows' => $rows, 'ctx'=>$ctx]);
    }

    // Piagam penghargaan untuk SEMUA peringkat di leger (latar: sertifikat berwarna).
    public function sertifikat($id = null)
    {
        $rows = array_values(array_filter(rekapKelas()['rows'], fn($r) => $r['rank']));
        usort($rows, fn($a, $b) => $a['rank'] <=> $b['rank'] ?: strcmp($a['nama'], $b['nama']));
        if ($id !== null) $rows = array_values(array_filter($rows, fn($r) => $r['id'] == $id));
        return view('sertifikat', ['rows' => $rows, 'sk' => sekolah(), 'satu' => $id !== null]);
    }

    // Grafik capaian siswa (lembar "Grafik Capaian Siswa" di Excel).
    public function grafik(\Illuminate\Http\Request $r)
    {
        $rekap = rekapKelas();
        $rows = $rekap['rows'];
        $pilih = collect($rows)->firstWhere('id', (int)$r->query('siswa')) ?? ($rows[0] ?? null);
        $data = [];
        foreach ($rekap['mapel'] as $i => $m) {
            $kolom = array_filter(array_map(fn($row) => $row['na'][$i] ?? null, $rows), fn($v) => $v !== null);
            $data[] = ['mapel' => $m['nama'], 'kktp' => (int)$m['kktp'], 'na' => $pilih['na'][$i] ?? null, 'rata' => count($kolom) ? array_sum($kolom) / count($kolom) : null];
        }
        return view('grafik', ['rows' => $rows, 'pilih' => $pilih, 'data' => $data]);
    }
}
