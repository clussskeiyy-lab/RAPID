<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use App\Services\ArsipSemester;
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
                    $h = $rekap['hasil'][$s['id']][$x['id']];
                    if ($h['na'] !== null) $anak[] = ['mapel' => $x['nama'], 'kktp' => $x['kktp'], 'na' => $h['na'], 'desk' => deskripsi($s, $h, $x['kktp'], $sk)];
                }
                if (!$anak) continue;
                $item[] = ['tipe' => 'grup', 'no' => ++$no, 'mapel' => $kel === 'seni' ? 'Seni (Pilihan)' : 'Muatan Lokal'];
                foreach ($anak as $k => $a) $item[] = ['tipe' => 'anak', 'huruf' => chr(97 + $k)] + $a;
            } else {
                $h = $rekap['hasil'][$s['id']][$m['id']];
                $item[] = ['tipe' => 'mapel', 'no' => ++$no, 'mapel' => $m['nama'], 'kktp' => $m['kktp'], 'na' => $h['na'], 'desk' => deskripsi($s, $h, $m['kktp'], $sk)];
            }
        }
        $r = collect($rekap['rows'])->firstWhere('id', $s['id']);
        $catatan = catatanAkhir($s['catatan'], $r['rank'] ?? null, count($rekap['rows']), $sk['mode_catatan'] ?? 'saran');
        return ['s' => $s, 'baris' => $item, 'ekskul' => daftarEkskul($s), 'catatan' => $catatan, 'rank' => $r['rank'] ?? null, 'rata' => $r['rata'] ?? null];
    }

    private function tampil(array $siswa, $judul)
    {
        abort_unless($siswa, 404, 'Tidak ada rapor untuk dicetak.');
        $sk = sekolah(); $rekap = rekapKelas(); $mapel = $rekap['mapel'];
        $pakets = array_map(fn($s) => $this->paket($s, $sk, $mapel, $rekap), $siswa);
        return view('rapor', ['pakets' => $pakets, 'sk' => $sk, 'judul' => $judul]);
    }

    public function index()
    {
        $this->bukaPeriode();
        $q = $this->siswaKelas();
        $status = request()->query('status_siswa');
        if (in_array($status, ['aktif','nonaktif','lulus'], true)) $q->where('status_siswa', $status);
        return view('rapor_pilih', ['siswa' => arr($q->orderBy('nama')->get())]);
    }

    public function show($id)
    {
        $this->bukaPeriode();
        $s = $this->siswaKelas()->where('id', $id)->first();
        abort_unless($s, 404);
        return $this->tampil([$s], 'Rapor siswa');
    }

    public function semua()
    {
        $this->bukaPeriode();
        $q = $this->siswaKelas();
        $status = request()->query('status_siswa');
        if (in_array($status, ['aktif','nonaktif','lulus'], true)) $q->where('status_siswa', $status);
        return $this->tampil($q->orderBy('nama')->get()->all(), 'Rapor seluruh siswa');
    }

    // Akses tingkat lain hanya untuk tampilan arsip; tidak mengubah kelas aktif sesi.
    private function bukaPeriode(): void
    {
        ArsipSemester::buka();
        if (request()->attributes->has('arsip_periode') || request()->boolean('dari_arsip')) {
            $kelas = request()->query('kelas', kls());
            abort_unless(is_scalar($kelas) && in_array((string)$kelas, ['1','2','3','4','5','6'], true), 422);
            request()->attributes->set('kelas_tugas', (int)$kelas);
        }
    }

    public function pilihan()
    {
        $this->bukaPeriode();
        $v = request()->validate(['siswa'=>'required|array|min:1|max:1000','siswa.*'=>'required|integer|min:1|distinct']);
        $ids = $v['siswa'];
        $siswa = $this->siswaKelas()->whereIn('id', $ids)->orderBy('nama')->get()->all();
        abort_unless(count($siswa) === count($ids), 404, 'Ada siswa di luar kelas atau periode yang dipilih.');
        return $this->tampil($siswa, 'Rapor pilihan');
    }

    public function arsipSiswa()
    {
        $this->bukaPeriode();
        return $this->daftarArsip(false, collect(), null);
    }

    private function akunArsipOperator(): array
    {
        $op = AkunService::operatorDari((int)session('akun_id'));
        abort_unless($op, 403);
        $akun = AkunService::pusat()->table('akun')->where('sekolah_pusat_id', $op->sekolah_pusat_id)
            ->where('peran', 'Wali Kelas')->orderBy('nama')->get(['id','nama']);
        $id = request()->query('akun', $akun->first()->id ?? null);
        if ($id === null) return [$akun, null];
        abort_unless(is_scalar($id) && ctype_digit((string)$id) && $akun->contains(fn($a) => (int)$a->id === (int)$id), 404);
        return [$akun, (int)$id];
    }

    private function bukaArsipOperator(int $id): void
    {
        // Akun telah divalidasi terhadap sekolah operator; tidak mengubah sesi kelola.
        abort_unless(AkunDb::ada($id), 404, 'Database wali kelas tidak tersedia.');
        $c = AkunDb::sambung($id, 'arsip_operator');
        DB::setDefaultConnection('arsip_operator');
        request()->attributes->set('sekolah_tugas', (int)$c->table('sekolah')->orderBy('id')->value('id'));
        ArsipSemester::buka($id);
        $kelas = request()->query('kelas', 6);
        abort_unless(is_scalar($kelas) && in_array((string)$kelas, ['1','2','3','4','5','6'], true), 422);
        request()->attributes->set('kelas_tugas', (int)$kelas);
        request()->attributes->set('arsip_operator', $id);
    }

    public function arsipOperator()
    {
        [$akun, $id] = $this->akunArsipOperator();
        if ($id !== null) $this->bukaArsipOperator($id);
        return $this->daftarArsip(true, $akun, $id);
    }

    public function raporArsipOperator($id)
    {
        [, $wali] = $this->akunArsipOperator();
        abort_unless($wali !== null, 404);
        $this->bukaArsipOperator($wali);
        $s = $this->siswaKelas()->where('id', $id)->first();
        abort_unless($s, 404);
        return $this->tampil([$s], 'Rapor arsip siswa');
    }

    private function daftarArsip(bool $operator, $akun, ?int $wali)
    {
        $status = request()->query('status_siswa', 'arsip');
        if (!in_array($status, ['arsip','lulus','nonaktif','semua'], true)) $status = 'arsip';
        $siswa = [];
        if (!$operator || $wali !== null) {
            $q = $this->siswaKelas();
            if ($status === 'arsip') $q->whereIn('status_siswa', ['nonaktif','lulus']);
            elseif ($status !== 'semua') $q->where('status_siswa', $status);
            $cari = request()->query('cari');
            if (is_string($cari) && trim($cari) !== '') {
                $cari = '%'.trim($cari).'%';
                $q->where(fn($w) => $w->where('nama','like',$cari)->orWhere('nis','like',$cari)->orWhere('nisn','like',$cari));
            }
            $siswa = arr($q->orderBy('nama')->get());
        }
        return view('siswa.arsip', compact('operator','akun','wali','status','siswa'));
    }

    public function leger()
    {
        ArsipSemester::buka();
        $rekap = rekapKelas();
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
        return view('leger', ['mapel' => $mapel, 'rows' => $rows]);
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
