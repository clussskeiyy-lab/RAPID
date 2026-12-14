<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Projek Penguatan Profil Pelajar Pancasila (lembar Skenario Projek, Penilaian P.1-3, Cat. Proses, Rapor Projek di Excel).
class ProjekController extends Controller
{
    private function nomor(Request $r): int { return max(1, min(3, (int)$r->query('p', 1))); }

    private function projek(int $no): array
    {
        $q = DB::table('p5_projek')->where('sekolah_id', sid())->where('kelas', kls())->where('no', $no);
        if (!$q->exists() && !modeLihat()) DB::table('p5_projek')->insert(['sekolah_id' => sid(), 'kelas' => kls(), 'no' => $no, 'sub_json' => '[]']);
        $p = (array)$q->first() + ['id' => 0, 'no' => $no, 'nama' => '', 'deskripsi' => '', 'sub_json' => '[]'];
        $p['subs'] = array_values(array_filter((array)json_decode($p['sub_json'] ?? '[]', true), fn($k) => p5Sub($k)));
        $p['dims'] = array_keys(p5Dimensi());
        return $p;
    }

    private function siswa(bool $semua = false) { return arr(DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls())->when(!$semua,fn($q)=>$q->where('status_siswa','aktif'))->orderBy('nama')->get()); }

    public function index(Request $r)
    {
        $no = $this->nomor($r);
        $semua = [];
        foreach ([1, 2, 3] as $n) { $x = $this->projek($n); $semua[$n] = trim((string)$x['nama']) ?: 'Belum diisi'; }
        return view('projek', ['no' => $no, 'p' => $this->projek($no), 'semua' => $semua, 'dimensi' => p5Dimensi(), 'sk' => sekolah()]);
    }

    public function simpan(Request $r, $no)
    {
        $no = max(1, min(3, (int)$no));
        $r->validate(['nama' => 'required|string|max:160', 'deskripsi' => 'nullable|string|max:2000', 'sub' => 'array']);
        $subs = [];
        foreach ((array)$r->input('sub', []) as $k) if ($k !== '' && p5Sub($k) && !in_array($k, $subs)) $subs[] = $k;
        $subs = array_slice($subs, 0, 9);
        $this->projek($no);
        DB::table('p5_projek')->where('sekolah_id', sid())->where('kelas', kls())->where('no', $no)
            ->update(['nama' => trim($r->nama), 'deskripsi' => $r->deskripsi, 'sub_json' => json_encode($subs)]);
        return redirect("/projek?p=$no")->with('status', "Skenario projek $no disimpan.");
    }

    public function nilai(Request $r)
    {
        $no = $this->nomor($r);
        $p = $this->projek($no);
        $nilai = []; $catatan = [];
        foreach (DB::table('p5_nilai')->where('projek_id', $p['id'])->get() as $x) $nilai[$x->siswa_id][$x->kunci] = $x->level;
        foreach (DB::table('p5_catatan')->where('projek_id', $p['id'])->get() as $x) $catatan[$x->siswa_id] = $x->catatan;
        return view('projek_nilai', ['no' => $no, 'p' => $p, 'siswa' => $this->siswa(), 'nilai' => $nilai, 'catatan' => $catatan]);
    }

    public function simpanNilai(Request $r, $no)
    {
        $p = $this->projek(max(1, min(3, (int)$no)));
        $ids = collect($this->siswa())->pluck('id')->all();
        $boleh = array_merge(array_map(fn($d) => "dim:$d", $p['dims']), array_map(fn($k) => "sub:$k", $p['subs']));
        DB::transaction(function () use ($r, $p, $ids, $boleh) {
            $catatanSaja = $r->boolean('hanya_catatan');
            $input = $catatanSaja ? (array)$r->input('c',[]) : (array)$r->input('n',[]);
            foreach ($input as $sid => $d) {
                if (!in_array((int)$sid, $ids)) continue;
                foreach (($catatanSaja ? [] : $boleh) as $k) {
                    $lv = $d[$k] ?? '';
                    DB::table('p5_nilai')->where('projek_id', $p['id'])->where('siswa_id', $sid)->where('kunci', $k)->delete();
                    if (isset(p5Level()[$lv])) DB::table('p5_nilai')->insert(['projek_id' => $p['id'], 'siswa_id' => $sid, 'kunci' => $k, 'level' => $lv]);
                }
                DB::table('p5_catatan')->where('projek_id', $p['id'])->where('siswa_id', $sid)->delete();
                if (trim((string)($r->input("c.$sid")) ) !== '') DB::table('p5_catatan')->insert(['projek_id' => $p['id'], 'siswa_id' => $sid, 'catatan' => trim($r->input("c.$sid"))]);
            }
        });
        return redirect("/projek/nilai?p={$p['no']}")->with('status', 'Penilaian projek disimpan.');
    }

    // Rapor projek: ?p=1|2|3 untuk satu projek, ?p=semua untuk seluruh projek yang sudah diisi (lembar R. 2 Projek / R. 3 Projek).
    public function rapor(Request $r, $id = null)
    {
        $pilih = $r->query('p', 'semua');
        $nomor = $pilih === 'dua' ? [1, 2] : ($pilih === 'semua' ? [1, 2, 3] : [max(1, min(3, (int)$pilih))]);
        $projek = array_values(array_filter(array_map(fn($n) => $this->projek($n), $nomor), fn($x) => trim((string)$x['nama']) !== '' || $x['subs']));
        $daftar = $this->siswa(true);
        if ($id !== null) { $daftar = array_values(array_filter($daftar, fn($s) => $s['id'] == $id)); abort_unless($daftar, 404); }
        $nilai = []; $catatan = [];
        foreach ($projek as $p) {
            foreach (DB::table('p5_nilai')->where('projek_id', $p['id'])->get() as $x) $nilai[$p['id']][$x->siswa_id][$x->kunci] = $x->level;
            foreach (DB::table('p5_catatan')->where('projek_id', $p['id'])->get() as $x) $catatan[$p['id']][$x->siswa_id] = $x->catatan;
        }
        return view('rapor_projek', ['siswa' => $daftar, 'projek' => $projek, 'nilai' => $nilai, 'catatan' => $catatan, 'sk' => sekolah(), 'final' => \App\Services\AlurRapor::status(\App\Services\ArsipRapor::akun(), kls(), \App\Services\Penugasan::periode(sekolah())) === 'final', 'pilih' => $pilih, 'satu' => $id !== null]);
    }
}
