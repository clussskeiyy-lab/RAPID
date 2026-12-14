<?php
namespace App\Http\Controllers;

use App\Services\AkunService;
use App\Services\Penugasan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenugasanController extends Controller
{
    private function operator()
    {
        return AkunService::operatorDari((int)session('akun_id'));
    }

    public function index(Request $r)
    {
        $op = $this->operator();
        $guru = Penugasan::akunSekolah($op, Penugasan::GURU)->get(['id','nama','peran','nip']);
        $wali = Penugasan::akunSekolah($op, ['Wali Kelas'])->get(['id','nama']);
        $pilih = $r->integer('guru', (int)($guru->first()->id ?? 0));
        abort_if($pilih && !$guru->contains('id', $pilih), 404);
        $daftarRombel = [];
        $urutanWali = [];
        $rombelWali = [];
        foreach ($wali as $w) {
            $rombelWali[$w->id] = Penugasan::rombelWali((int)$w->id);
            $berkode = array_filter($rombelWali[$w->id], fn ($kode) => trim((string)$kode) !== '');
            $tingkatPertama = array_key_first($berkode ?: $rombelWali[$w->id]);
            $urutanWali[$w->id] = [(int)($tingkatPertama ?? 7), (string)($rombelWali[$w->id][$tingkatPertama] ?? ''), $w->nama, (int)$w->id];
            foreach (Penugasan::katalog($w->id)->groupBy('kelas') as $tingkat => $daftar) {
                $daftarRombel[] = ['wali' => $w, 'tingkat' => $tingkat, 'daftar' => $daftar,
                    'urutan' => [(int)$tingkat, (string)$daftar->first()->rombel, $w->nama, (int)$w->id]];
            }
        }
        // Urutkan tampilan berdasarkan tingkat dan kode rombel, bukan nama wali.
        $wali = $wali->sort(fn ($a, $b) => self::bandingRombel($urutanWali[$a->id], $urutanWali[$b->id]))->values();
        usort($daftarRombel, fn ($a, $b) => self::bandingRombel($a['urutan'], $b['urutan']));
        $waliDipilih = $r->integer('wali', (int)($wali->first()->id ?? 0));
        if (!$wali->contains('id', $waliDipilih)) $waliDipilih = (int)($wali->first()->id ?? 0);
        $tersimpan = $this->pilihan($pilih);
        $versi = $this->versi($tersimpan);
        $arsip = AkunService::pusat()->table('arsip_tugas')->where('sekolah_id',$op->sekolah_pusat_id)
            ->where('guru_id',$pilih)->latest('id')->get();
        $bentrok = Penugasan::aktif()->where('g.sekolah_pusat_id',$op->sekolah_pusat_id)
            ->where('t.guru_id','<>',$pilih)->get()->keyBy(fn($t)=>"$t->wali_id/$t->kelas/$t->mapel_id");
        return view('penugasan', compact('arsip','bentrok','guru','wali','pilih','daftarRombel','tersimpan','versi','rombelWali','waliDipilih'));
    }

    private static function bandingRombel(array $a, array $b): int
    {
        $kodeA = trim($a[1]);
        $kodeB = trim($b[1]);
        return ($a[0] <=> $b[0])
            ?: (($kodeA === '') <=> ($kodeB === ''))
            ?: strnatcasecmp($kodeA, $kodeB)
            ?: strnatcasecmp($a[2], $b[2])
            ?: ($a[3] <=> $b[3]);
    }

    private function pilihan(int $guru)
    {
        return AkunService::pusat()->table('tugas_mengajar')->where('guru_id', $guru)->orderBy('id')->get()
            ->keyBy(fn ($t) => "$t->wali_id/$t->kelas/$t->mapel_id");
    }

    private function versi($daftar): string
    {
        return hash('sha256', Penugasan::periode(sekolah()).'|'.$daftar->pluck('id')->implode(','));
    }

    public function simpan(Request $r)
    {
        $d = $r->validate(['guru'=>'required|integer','versi'=>'required|string','pilih'=>'array','pilih.*'=>'string|distinct']);
        $op = $this->operator();
        $guru = Penugasan::akunSekolah($op, Penugasan::GURU)->where('id', $d['guru'])->first();
        abort_unless($guru, 404);
        $opsi = [];
        foreach (Penugasan::akunSekolah($op, ['Wali Kelas'])->pluck('id') as $wali) {
            foreach (Penugasan::katalog($wali) as $m) {
                $opsi["$wali/$m->kelas/$m->id"] = ['wali_id'=>$wali, 'kelas'=>$m->kelas, 'mapel_id'=>$m->id];
            }
        }
        $baru = array_flip($d['pilih'] ?? []);
        abort_if(array_diff_key($baru, $opsi), 422);
        $pusat = AkunService::pusat();
        $periode = Penugasan::periode(sekolah());
        $pusat->transaction(function () use ($pusat, $guru, $d, $baru, $opsi, $periode) {
            $lama = $this->pilihan($guru->id);
            if (!hash_equals($this->versi($lama), $d['versi'])) {
                throw ValidationException::withMessages(['versi'=>'Pembagian tugas sudah berubah. Muat ulang sebelum menyimpan.']);
            }
            // Penugasan tidak boleh diubah untuk mapel yang sudah diserahkan atau kelas yang dikunci.
            foreach ($lama as $key=>$t) if (isset($opsi[$key]) && !isset($baru[$key])) {
                \App\Services\AlurRapor::kunci((int)$t->wali_id,(int)$t->kelas);
                Penugasan::kunciMapel((int)$t->wali_id,(int)$t->kelas,(int)$t->mapel_id);
            }
            foreach (array_keys($baru) as $key) if (!$lama->has($key)) {
                $o=$opsi[$key]; \App\Services\AlurRapor::kunci((int)$o['wali_id'],(int)$o['kelas']);
                Penugasan::kunciMapel((int)$o['wali_id'],(int)$o['kelas'],(int)$o['mapel_id']);
            }
            $tabel = $pusat->table('tugas_mengajar');
            foreach ($lama as $key => $t) {
                if (isset($opsi[$key]) && !isset($baru[$key])) (clone $tabel)->where('id', $t->id)->delete();
            }
            foreach (array_keys($baru) as $key) {
                if ($lama->has($key)) continue;
                $lain = (clone $tabel)->where($opsi[$key])->where('guru_id','<>',$guru->id)->exists();
                if ($lain) throw ValidationException::withMessages(['pilih'=>'Mapel dan rombel ini sudah memiliki pengajar. Cabut tugas lama dahulu.']);
                $tabel->insert(['guru_id'=>$guru->id] + $opsi[$key]);
            }
            Penugasan::arsip($guru->sekolah_pusat_id,$guru->id,$periode);
        });
        return redirect('/operator/tugas?guru='.$guru->id)->with('status', 'Tugas mengajar '.$guru->nama.' disimpan.');
    }

    public function siapkan(Request $r)
    {
        $r->merge(['paralel' => trim((string)$r->input('paralel', ''))]);
        $d = $r->validate([
            'wali'=>'required|integer', 'kelas'=>'required|integer|between:1,6',
            'aksi'=>'nullable|in:simpan_rombel,kelola_mapel',
            'paralel'=>'required_if:aksi,simpan_rombel|nullable|regex:/^[A-Za-z0-9]+$/|max:8',
        ], ['paralel.required_if'=>'Isi kode rombel terlebih dahulu, misalnya A atau B.']);
        $op = $this->operator();
        $wali = Penugasan::akunSekolah($op, ['Wali Kelas'])->where('id', $d['wali'])->first();
        abort_unless($wali, 404);
        $tingkat = (int)$d['kelas'];
        $kode = $r->filled('paralel') ? strtoupper($d['paralel']) : null;
        $simpanSaja = ($d['aksi'] ?? '') === 'simpan_rombel';

        if ($kode !== null) {
            foreach (Penugasan::akunSekolah($op, ['Wali Kelas'])->pluck('id') as $id) {
                if ($id == $wali->id) continue;
                $rombelLain = Penugasan::rombelWali((int)$id);
                if (($rombelLain[$tingkat] ?? '') === $kode) {
                    throw ValidationException::withMessages(['paralel'=>'Rombel kelas '.$tingkat.$kode.' sudah dimiliki wali lain.']);
                }
            }
        }

        Penugasan::bukaKelas((int)$wali->id, $tingkat);
        \App\Services\AlurRapor::kunci((int)$wali->id,$tingkat);
        // Simpan profil dan mapel ke database semester aktif milik wali, bukan milik operator.
        DB::connection('akun')->transaction(function () use ($tingkat, $kode) {
            GerbangController::siapkanKelas(sid(), $tingkat);
            if ($kode !== null) {
                $kelas = DB::connection('akun')->table('kelas')->where('sekolah_id', sid())->where('tingkat', $tingkat);
                // Koreksi kode rombel pada tingkat yang sama; ID kelas, mapel dan nilai tetap.
                $kelas->update(['rombel'=>$kode]);
                if ((string)$kelas->value('rombel') !== $kode) {
                    throw ValidationException::withMessages(['paralel'=>'Rombel belum berhasil disimpan. Silakan coba kembali.']);
                }
            }
        });
        $tujuan = $simpanSaja
            ? '/operator/tugas?wali='.$wali->id.'&guru='.$wali->id.'&tingkat='.$tingkat.'#mapel'
            : '/operator/mapel/'.$wali->id.'/'.$tingkat;
        $res = redirect($tujuan);
        if ($kode !== null) {
            $res->with('status', 'Rombel berhasil disimpan: '.$wali->nama.' — Wali Kelas '.$tingkat.$kode.'.');
        }
        return $res;
    }

    public function lembar(Request $r, int $id, NilaiController $nilai)
    {
        $t = Penugasan::aktif()->where('t.guru_id', session('akun_id'))->where('t.id', $id)->first();
        abort_unless($t, 403, 'Akses mengajar untuk kelas ini tidak tersedia.');
        Penugasan::bukaKelas($t->wali_id, $t->kelas);
        $m = DB::table('mapel')->where('sekolah_id', sid())->where('kelas', kls())->where('aktif', 1)->where('id', $t->mapel_id)->first();
        abort_unless($m, 403, 'Mata pelajaran sudah dinonaktifkan.');
        $r->attributes->set('tugas', $t);
        if ($r->isMethod('post')) {
            \App\Services\AlurRapor::kunci((int)$t->wali_id,(int)$t->kelas);
            abort_if(AkunService::pusat()->table('penyerahan_mapel')->where('tugas_id',$t->id)->where('periode',Penugasan::periode(sekolah()))->exists(),423,'Nilai sudah diserahkan. Minta wali kelas mengembalikannya.');
            abort_unless((int)$r->input('mapel') === (int)$m->id, 403);
            $r->merge(['kktp'=>$m->kktp]);
            return $nilai->simpan($r);
        }
        return $nilai->index($r);
    }
}
