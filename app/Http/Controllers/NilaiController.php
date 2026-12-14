<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NilaiController extends Controller
{
    private function mapelMilik($id) { return DB::table('mapel')->where('sekolah_id', sid())->where('kelas', kls())->where('id', $id); }

    public function index(Request $r)
    {
        $mapel = mapelKelas();
        if ($tugas = $r->attributes->get('tugas')) {
            $mapel = array_values(array_filter($mapel, fn ($m) => $m['id'] == $tugas->mapel_id));
            abort_unless($mapel, 403);
        }
        if (!$mapel) return redirect('/mapel')->with('status', 'Aktifkan atau tambahkan mata pelajaran sebelum mengisi nilai.');
        $cur   = collect($mapel)->firstWhere('id', (int)$r->query('mapel', $mapel[0]['id'] ?? 0)) ?? $mapel[0];
        $mid   = $cur['id'];
        $siswa = arr(DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls())->where('status_siswa','aktif')->orderBy('nama')->get());
        // Mapel agama: tiap agama punya TP sendiri, jadi daftar siswa dan TP disaring menurut agama.
        $agamaList = []; $agamaPilih = null;
        $tpQ = DB::table('tp')->where('mapel_id', $mid);
        if ($cur['is_agama'] ?? 0) {
            $agamaList = array_values(array_unique(array_filter(array_column($siswa, 'agama'))));
            $agamaPilih = in_array($r->query('agama'), $agamaList) ? $r->query('agama') : ($agamaList[0] ?? null);
            $siswa = array_values(array_filter($siswa, fn($x) => $x['agama'] === $agamaPilih));
            $tpQ->where(fn($w) => $w->whereNull('agama')->orWhere('agama', $agamaPilih));
        }
        $groups = $tpQ->orderBy('id')->get()->groupBy('jenis');
        $tp = [];
        foreach (['F', 'S'] as $jenis) {
            foreach (\App\Support\KolomTp::susun($groups->get($jenis, collect())) as $slot => $row) {
                $t = (array)$row;
                $t['slot'] = $slot;
                $t['kode'] = $t['kode'] ?: ($jenis === 'F' ? 'TP' . $slot : null);
                $tp[] = $t;
            }
        }
        $tpF = array_values(array_filter($tp, fn($t) => $t['jenis'] === 'F')); $tpS = array_values(array_filter($tp, fn($t) => $t['jenis'] === 'S'));
        $data = \App\Services\RekapNilai::muat($siswa, [$cur]);
        $nilai = $data['angka']; $sas = []; $hit = []; $desk = []; $skol = sekolah();
        foreach ($siswa as $s) {
            $sas[$s['id']] = $data['sas'][$s['id']][$mid] ?? [];
            $hit[$s['id']] = $data['hasil'][$s['id']][$mid];
            $desk[$s['id']] = deskripsi($s, $hit[$s['id']], $cur['kktp'], $skol);
        }
        return view('nilai', compact('mapel', 'cur', 'tp', 'tpF', 'tpS', 'siswa', 'nilai', 'sas', 'hit', 'desk', 'agamaList', 'agamaPilih', 'skol'));
    }
    public function tambahTp(Request $r)
    {
        abort_unless($this->mapelMilik($r->mapel)->exists(), 404);
        $agama = $this->mapelMilik($r->mapel)->value('is_agama') ? ($r->agama ?: null) : null;
        $jenis = $r->jenis === 'S' ? 'S' : 'F';
        $q = DB::table('tp')->where('mapel_id', $r->mapel)->where('jenis', $jenis);
        if ($agama) $q->where(fn($w) => $w->whereNull('agama')->orWhere('agama', $agama));
        $r->validate(['nama' => 'required|string|max:1500']);
        try {
            $urut = \App\Support\KolomTp::kosong(\App\Support\KolomTp::susun($q->orderBy('id')->get()), $jenis);
        } catch (\DomainException $e) {
            return back()->withErrors(['nama' => $e->getMessage()]);
        }
        $kode = trim((string)$r->kode) !== '' ? trim($r->kode) : ($jenis === 'F' ? 'TP' . $urut : null);
        DB::table('tp')->insert(['mapel_id' => $r->mapel, 'jenis' => $jenis, 'nama' => $r->nama, 'agama' => $agama,
            'kode' => $kode, 'lingkup' => trim((string)$r->lingkup) ?: null, 'urut' => $urut]);
        return redirect('/nilai?mapel=' . (int)$r->mapel . ($agama ? '&agama=' . urlencode($agama) : ''))->with('status', 'Tujuan pembelajaran berhasil ditambahkan.');
    }
    public function hapusTp($id)
    {
        $m = DB::table('tp')->where('id', $id)->value('mapel_id');
        abort_unless($m && $this->mapelMilik($m)->exists(), 404);
        DB::table('nilai')->where('tp_id', $id)->delete();
        DB::table('tp')->where('id', $id)->delete();
        return redirect('/nilai?mapel=' . (int)$m)->with('status', 'Tujuan pembelajaran berhasil dihapus.');
    }
    public function simpan(Request $r)
    {
        $mid = (int)$r->mapel;
        abort_unless($this->mapelMilik($mid)->exists(), 404);
        $murid = DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls())->where('status_siswa','aktif');
        $tujuan = DB::table('tp')->where('mapel_id', $mid);
        if ($this->mapelMilik($mid)->value('is_agama')) {
            $r->validate(['agama'=>'nullable|string|max:100']);
            $murid->where('agama', $r->agama);
            $tujuan->where(fn ($q) => $q->whereNull('agama')->orWhere('agama', $r->agama));
        }
        $boleh = $murid->pluck('id')->all();
        $tpBoleh = $tujuan->pluck('id')->all();
        if ($r->has('perubahan')) {
            $r->validate(['perubahan' => 'required|json']);
            $data = json_decode($r->perubahan, true);
            abort_unless(is_array($data) && is_array($data['n'] ?? null) && is_array($data['sas'] ?? null), 422);
            array_walk_recursive($data, static function (&$value) { if ($value === '') $value = null; });
            $r->merge(['n' => $data['n'], 'sas' => $data['sas']]);
        }
        $r->validate(['kktp' => 'required|integer|between:0,100', 'n' => 'sometimes|array', 'n.*' => 'array', 'sas' => 'sometimes|array', 'sas.*' => 'array',
            'n.*.*' => 'nullable|numeric|between:0,100',
            'sas.*.*' => 'nullable|numeric|between:0,100']);
        foreach (['n' => $tpBoleh, 'sas' => [1, 2]] as $jenis => $kolom) {
            $baris = $r->input($jenis, []);
            abort_if(array_diff(array_keys($baris), $boleh), 422, 'Daftar siswa berubah. Buka kembali lembar nilai.');
            foreach ($baris as $isi) {
                abort_if(array_diff(array_keys($isi), $kolom), 422, 'Kolom penilaian berubah. Buka kembali lembar nilai.');
            }
        }
        $perubahan=[];
        DB::transaction(function () use ($r, $mid, &$perubahan) {
            if (!$r->attributes->has('tugas')) DB::table('mapel')->where('id', $mid)->update(['kktp' => (int)$r->kktp]);
            foreach ($r->input('n', []) as $sid => $baris) {
                foreach ($baris as $tid => $v) {
                    $kunci = ['siswa_id' => $sid, 'tp_id' => $tid];
                    $lama=DB::table('nilai')->where($kunci)->value('nilai');
                    $baru=$v===null||$v===''?null:(float)$v;
                    if (($lama===null?null:(float)$lama)!==$baru) $perubahan[]=['jenis'=>'TP']+$kunci+['lama'=>$lama,'baru'=>$baru];
                    if ($v === null || $v === '') DB::table('nilai')->where($kunci)->delete();
                    else DB::table('nilai')->updateOrInsert($kunci, ['nilai' => max(0, min(100, (float)$v))]);
                }
            }
            // Sumatif akhir semester: 2 kolom (slot 1 dan 2), nilai AS = rata-rata kolom yang terisi.
            foreach ($r->input('sas', []) as $sid => $slots) {
                foreach ((array)$slots as $slot => $v) {
                    $kunci = ['siswa_id' => $sid, 'mapel_id' => $mid, 'slot' => $slot];
                    $lama=DB::table('sas')->where($kunci)->value('nilai');
                    $baru=$v===null||$v===''?null:(float)$v;
                    if (($lama===null?null:(float)$lama)!==$baru) $perubahan[]=['jenis'=>'SAS']+$kunci+['lama'=>$lama,'baru'=>$baru];
                    if ($v === null || $v === '') DB::table('sas')->where($kunci)->delete();
                    else DB::table('sas')->updateOrInsert($kunci, ['nilai' => max(0, min(100, (float)$v))]);
                }
            }
        });
        if ($perubahan) \App\Services\AkunService::pusat()->table('riwayat_nilai')->insert(['sekolah_id'=>akun()['sekolah_pusat_id'],'aktor'=>session('akun_id'),'wali_id'=>$r->attributes->get('tugas')->wali_id ?? (session('kelola_akun_id') ?: session('akun_id')),'kelas'=>kls(),'periode'=>\App\Services\Penugasan::periode(sekolah()),'perubahan'=>json_encode($perubahan,JSON_THROW_ON_ERROR),'waktu'=>now()]);
        if ($t = $r->attributes->get('tugas')) {
            return redirect('/mengajar/'.$t->id.($r->agama ? '?agama='.urlencode($r->agama) : ''))
                ->with('status', 'Nilai tersimpan di kelas '.$t->kelas.' dan dapat dibuka oleh '.$t->wali.'.');
        }
        return redirect('/nilai?mapel=' . $mid . ($r->agama ? '&agama=' . urlencode($r->agama) : ''))->with('status', 'Nilai kelas berhasil disimpan.');
    }
}
