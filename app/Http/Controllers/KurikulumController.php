<?php
namespace App\Http\Controllers;

use App\Services\{AkunService, AlurRapor, Penugasan};
use App\Support\{Audit, KolomTp};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KurikulumController extends Controller
{
    private function pusat() { return AkunService::pusat(); }
    private function sekolahId(): int {
        $id=(int)(akun()['sekolah_pusat_id'] ?? 0);
        abort_unless($id && !session('kelola_akun_id'),403);
        return $id;
    }
    private function periode(): string { return Penugasan::periode(sekolah()); }
    private function fase(int $kelas): string { return $kelas <= 2 ? 'A' : ($kelas <= 4 ? 'B' : 'C'); }
    private function kunciMapel(string $nama): string { return mb_strtolower(preg_replace('/\s+/u',' ',trim($nama))); }
    private function versi($periode=null) {
        return $this->pusat()->table('kurikulum_versi')->where('sekolah_id',$this->sekolahId())->where('periode',$periode ?? $this->periode());
    }
    private function aktif($periode=null) { return $this->versi($periode)->where('status','aktif')->latest('id')->first(); }
    private function dataAktor(): array { return ['aktor'=>(int)session('akun_id'),'waktu'=>now()]; }
    private function cekPeriode(Request $r): void { abort_unless($r->input('periode')===$this->periode(),409,'Periode berubah. Buka kembali formulir.'); }
    private function terkunciSekolah(): bool {
        $p=$this->pusat(); $id=$this->sekolahId(); $periode=$this->periode();
        $wali=$p->table('akun')->where('sekolah_pusat_id',$id)->select('id');
        if ($p->table('finalisasi_rapor')->whereIn('wali_id',$wali)->where('periode',$periode)->whereIn('status',['diajukan','final'])->exists()) return true;
        $tugas=$p->table('tugas_mengajar')->whereIn('wali_id',$wali)->select('id');
        return $p->table('penyerahan_mapel')->whereIn('tugas_id',$tugas)->where('periode',$periode)->exists();
    }
    private function guru(): int {
        $this->sekolahId(); abort_unless(in_array(peranAktor(),Penugasan::GURU,true),403);
        return (int)session('akun_id');
    }
    /** Katalog tanpa membuka nilai siswa; hanya tugas aktif milik akun sendiri. */
    private function tugasGuru() {
        return Penugasan::katalogGuru($this->guru())
            ->sortBy([['kelas','asc'],['rombel','asc'],['mapel','asc']])->values();
    }
    private function konteks(int $id, Request $r): array {
        $tugas=$this->tugasGuru(); $t=$tugas->firstWhere('id',$id); abort_unless($t,403,'Penugasan ini bukan milik Anda atau sudah tidak aktif.');
        Penugasan::bukaKelas((int)$t->wali_id,(int)$t->kelas);
        $m=DB::table('mapel')->where('sekolah_id',sid())->where('kelas',kls())->where('aktif',1)->where('id',$t->mapel_id)->first();
        abort_unless($m,404); $periode=$this->periode(); $fase=$this->fase((int)$t->kelas);
        $agamaList=[];
        if ($m->is_agama) {
            $agamaList=array_values(array_unique(array_filter(array_merge(['Islam','Kristen','Katolik','Hindu','Budha','Konghucu'],DB::table('siswa')->where('sekolah_id',sid())->where('kelas',kls())->distinct()->pluck('agama')->all()))));
        }
        $agama=$agamaList ? (string)$r->input('agama',$agamaList[0]) : '';
        abort_if($agamaList && !in_array($agama,$agamaList,true),422,'Agama tidak valid.');
        $terkunci=AlurRapor::status((int)$t->wali_id,(int)$t->kelas,$periode)!=='draf' || $this->pusat()->table('penyerahan_mapel')->where('tugas_id',$t->id)->where('periode',$periode)->exists();
        $kur=$this->aktif(); $cp=null;
        if ($kur) $cp=$this->pusat()->table('kurikulum_cp')->where('kurikulum_id',$kur->id)->where('fase',$fase)->where('kunci_mapel',$this->kunciMapel($m->nama))->where('agama',$agama)->where('status','aktif')->latest('id')->first();
        $key=['sekolah_id'=>$this->sekolahId(),'wali_id'=>$t->wali_id,'kelas'=>$t->kelas,'mapel_id'=>$m->id,'periode'=>$periode,'agama'=>$agama];
        $rencana=$this->pusat()->table('rencana_pembelajaran')->where($key)->first();
        return compact('tugas','t','m','periode','fase','agamaList','agama','terkunci','kur','cp','key','rencana');
    }
    private function kolom(array $c,string $jenis): array {
        $q=DB::table('tp')->where('mapel_id',$c['m']->id)->where('jenis',$jenis);
        if ($c['m']->is_agama) $q->where(fn($w)=>$w->whereNull('agama')->orWhere('agama',$c['agama']));
        return KolomTp::susun($q->orderBy('id')->get());
    }
    public function index(Request $r) {
        $tugas=$this->tugasGuru();
        if ($r->filled('tugas')) { $id=$r->validate(['tugas'=>'required|integer'])['tugas']; abort_unless($tugas->contains('id',$id),403); return redirect('/kurikulum/tugas/'.$id); }
        return view('kurikulum.guru',['tugas'=>$tugas,'periode'=>$this->periode(),'kur'=>$this->aktif(),'t'=>null]);
    }
    public function detail(Request $r,int $id) {
        $c=$this->konteks($id,$r); $kolom=[];
        foreach(['F','S'] as $jenis) $kolom[$jenis]=$this->kolom($c,$jenis);
        $salin=$c['tugas']->filter(fn($x)=>(int)$x->id!==$id && (int)$x->kelas===(int)$c['t']->kelas && $this->kunciMapel($x->mapel)===$this->kunciMapel($c['m']->nama));
        $usulan=$c['kur'] ? $this->pusat()->table('kurikulum_cp')->where('kurikulum_id',$c['kur']->id)->where('fase',$c['fase'])->where('kunci_mapel',$this->kunciMapel($c['m']->nama))->where('agama',$c['agama'])->where('aktor',session('akun_id'))->latest('id')->get() : collect();
        return view('kurikulum.guru',$c+compact('kolom','salin','usulan'));
    }
    private function balik(array $c) { return redirect('/kurikulum/tugas/'.$c['t']->id.($c['agama']?'?agama='.urlencode($c['agama']):'')); }
    public function simpan(Request $r,int $id) {
        $c=$this->konteks($id,$r); $this->cekPeriode($r);
        abort_if($c['terkunci'],423,'Nilai sudah diserahkan atau rapor dikunci.');
        $aksi=$r->validate(['aksi'=>'required|in:tp,rencana,kktp,usulan,salin'])['aksi'];
        if($aksi==='tp') {
            $d=$r->validate(['jenis'=>'required|in:F,S','baris'=>'required|array|max:100','baris.*.nama'=>'nullable|string|max:1500','baris.*.kode'=>'nullable|string|max:40','baris.*.lingkup'=>'nullable|string|max:500']);
            $jenis=$d['jenis']; $rows=$this->kolom($c,$jenis);
            DB::transaction(function() use($c,$d,$jenis,$rows){
                foreach($d['baris'] as $slot=>$row) {
                    abort_unless(ctype_digit((string)$slot) && (int)$slot>=1 && ((int)$slot<=KolomTp::batas($jenis)||isset($rows[$slot])),422);
                    $lama=$rows[$slot]??null; $nama=trim($row['nama']??'');
                    if($nama==='') {
                        if($lama) throw ValidationException::withMessages(['baris'=>'Kolom '.$slot.' yang sudah ada tidak boleh dikosongkan.']);
                        continue;
                    }
                    $isi=['nama'=>$nama,'kode'=>$jenis==='F'?(trim($row['kode']??'')?:'TP'.$slot):null,'lingkup'=>$jenis==='S'?$nama:(trim($row['lingkup']??'')?:null),'urut'=>(int)$slot];
                    if($lama) {
                        // TP agama umum berlaku untuk agama lain juga. Jangan ubah dari konteks satu agama.
                        if($c['m']->is_agama && $lama->agama===null) {
                            foreach($isi as $k=>$v) if ((string)$lama->$k!==(string)$v) throw ValidationException::withMessages(['baris'=>'TP umum hanya dapat diubah wali kelas.']);
                            continue;
                        }
                        DB::table('tp')->where('id',$lama->id)->update($isi);
                    } else DB::table('tp')->insert($isi+['mapel_id'=>$c['m']->id,'jenis'=>$jenis,'agama'=>$c['agama']?:null]);
                }
            });
        } elseif($aksi==='kktp') {
            $d=$r->validate(['kktp'=>'required|integer|between:0,100']);
            DB::table('mapel')->where('id',$c['m']->id)->update(['kktp'=>$d['kktp']]);
        } elseif($aksi==='rencana') {
            $d=$r->validate(['analisis'=>'nullable|string|max:12000','atp'=>'nullable|string|max:16000']);
            $this->pusat()->table('rencana_pembelajaran')->updateOrInsert($c['key'],['analisis'=>$d['analisis']??null,'atp'=>$d['atp']??null,'cp_id'=>$c['cp']->id??null]+$this->dataAktor());
        } elseif($aksi==='usulan') {
            abort_unless($c['kur'],422,'Operator harus mengaktifkan kurikulum dahulu.');
            abort_if($this->terkunciSekolah(),423,'Referensi kurikulum periode ini sudah dikunci.');
            $d=$r->validate(['isi'=>'required|string|max:30000','sumber'=>'required|string|max:500']);
            $this->pusat()->table('kurikulum_cp')->insert(['kurikulum_id'=>$c['kur']->id,'fase'=>$c['fase'],'mapel'=>$c['m']->nama,'kunci_mapel'=>$this->kunciMapel($c['m']->nama),'agama'=>$c['agama'],'status'=>'usulan']+$d+$this->dataAktor());
        } else {
            $d=$r->validate(['tujuan'=>'required|integer']);
            abort_if((int)$d['tujuan']===$id,422);
            $source=DB::table('tp')->where('mapel_id',$c['m']->id)->orderBy('id')->get();
            if($source->isEmpty()) return back()->withErrors(['tujuan'=>'Belum ada TP atau lingkup materi untuk disalin.']);
            $target=$this->konteks((int)$d['tujuan'],$r);
            abort_if($target['terkunci'] || (int)$target['t']->kelas!==(int)$c['t']->kelas || $this->kunciMapel($target['m']->nama)!==$this->kunciMapel($c['m']->nama) || (bool)$target['m']->is_agama!==(bool)$c['m']->is_agama,403,'Rombel tujuan tidak sesuai atau terkunci.');
            DB::transaction(function() use($target,$source){
                $mid=$target['m']->id;
                if(DB::table('tp')->where('mapel_id',$mid)->exists() || DB::table('sas')->where('mapel_id',$mid)->exists()) throw ValidationException::withMessages(['tujuan'=>'Rombel tujuan sudah berisi TP atau nilai. Salin tidak akan menimpa data.']);
                foreach($source as $row) { $isi=(array)$row; unset($isi['id']); $isi['mapel_id']=$mid; DB::table('tp')->insert($isi); }
            });
        }
        Audit::catat('Kurikulum pembelajaran',"Tugas #$id · $aksi · {$c['periode']}");
        return $this->balik($c)->with('status','Perubahan pembelajaran berhasil disimpan.');
    }
    private function admin(): string {
        $this->sekolahId(); $peran=peranAktor(); abort_unless(in_array($peran,['Operator Sekolah','Kepala Sekolah'],true),403); return $peran;
    }
    public function sekolah(Request $r) {
        $peran=$this->admin(); $aktif=$this->periode(); $periodeList=$this->pusat()->table('kurikulum_versi')->where('sekolah_id',$this->sekolahId())->distinct()->pluck('periode')->prepend($aktif)->unique()->values();
        $periode=$r->query('periode',$aktif); abort_unless($periodeList->contains($periode),404);
        $versi=$this->versi($periode)->latest('id')->get(); $kur=$this->aktif($periode);
        $cp=$this->pusat()->table('kurikulum_cp')->whereIn('kurikulum_id',$versi->pluck('id'))->latest('id')->get();
        $mapel=collect();
        foreach(AlurRapor::akunSekolah() as $w) foreach(Penugasan::katalog($w->id) as $m) $mapel->push($m->nama);
        $mapel=$mapel->unique()->sort()->values(); $terkunci=$periode!==$aktif||$this->terkunciSekolah();
        return view('kurikulum.sekolah',compact('peran','aktif','periodeList','periode','versi','kur','cp','mapel','terkunci'));
    }
    public function simpanSekolah(Request $r) {
        $peran=$this->admin(); $this->cekPeriode($r); abort_if($this->terkunciSekolah(),423,'Kurikulum periode ini terkunci karena nilai sudah diserahkan atau rapor diajukan/final.');
        $aksi=$r->validate(['aksi'=>'required|in:kurikulum,cp,teruskan,tolak,aktifkan_kurikulum,aktifkan_cp'])['aksi'];
        $p=$this->pusat();
        $p->transaction(function() use($r,$peran,$aksi,$p){
            if($aksi==='kurikulum') {
                abort_unless($peran==='Operator Sekolah',403);
                $d=$r->validate(['nama'=>'required|string|max:255','sumber'=>'required|string|max:500']);
                $p->table('kurikulum_versi')->insert(['sekolah_id'=>$this->sekolahId(),'periode'=>$this->periode(),'status'=>'draf']+$d+$this->dataAktor()); return;
            }
            if($aksi==='cp') {
                abort_unless($peran==='Operator Sekolah',403); $kur=$this->aktif(); abort_unless($kur,422,'Aktifkan kurikulum terlebih dahulu.');
                $d=$r->validate(['fase'=>'required|in:A,B,C','mapel'=>'required|string|max:255','agama'=>'nullable|string|max:100','isi'=>'required|string|max:30000','sumber'=>'required|string|max:500']);
                $d['agama']=trim($d['agama']??''); $p->table('kurikulum_cp')->insert(['kurikulum_id'=>$kur->id,'kunci_mapel'=>$this->kunciMapel($d['mapel']),'status'=>'draf']+$d+$this->dataAktor()); return;
            }
            $d=$r->validate(['id'=>'required|integer','jenis'=>'required|in:kurikulum,cp']);
            $review=['pemeriksa'=>session('akun_id'),'diperiksa'=>now()];
            if($d['jenis']==='kurikulum') {
                abort_unless($peran==='Kepala Sekolah' && in_array($aksi,['aktifkan_kurikulum','tolak'],true),403);
                $q=$this->versi()->where('id',$d['id'])->where('status','draf'); abort_unless((clone $q)->exists(),404);
                if($aksi==='aktifkan_kurikulum') { $this->versi()->where('status','aktif')->update(['status'=>'arsip']); $q->update(['status'=>'aktif']+$review); }
                else $q->update(['status'=>'ditolak']+$review);
                return;
            }
            $kur=$this->aktif(); abort_unless($kur,404);
            $q=$p->table('kurikulum_cp')->where('kurikulum_id',$kur->id)->where('id',$d['id']); $row=(clone $q)->first(); abort_unless($row,404);
            if($peran==='Operator Sekolah' && $row->status==='usulan' && in_array($aksi,['teruskan','tolak'],true)) $q->update(['status'=>$aksi==='teruskan'?'draf':'ditolak']+$review);
            elseif($peran==='Kepala Sekolah' && $row->status==='draf' && in_array($aksi,['aktifkan_cp','tolak'],true)) {
                if($aksi==='aktifkan_cp') {
                    $p->table('kurikulum_cp')->where(['kurikulum_id'=>$kur->id,'fase'=>$row->fase,'kunci_mapel'=>$row->kunci_mapel,'agama'=>$row->agama,'status'=>'aktif'])->update(['status'=>'arsip']);
                    $q->update(['status'=>'aktif']+$review);
                } else $q->update(['status'=>'ditolak']+$review);
            } else abort(403);
        });
        Audit::catat('Referensi kurikulum',"$aksi · ".$this->periode());
        return redirect('/kurikulum/sekolah')->with('status','Perubahan referensi berhasil disimpan.');
    }
}
