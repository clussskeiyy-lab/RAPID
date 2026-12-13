<?php
namespace App\Http\Controllers;

use App\Services\SoalAI;
use App\Services\SoalDocx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SoalController extends Controller
{
    private function meta(Request $r, array $sk): array
    {
        $tingkat = kls();
        return [
            'jenis' => $r->jenis === 'UAS' ? 'UAS' : 'UTS',
            'mapel' => trim((string)$r->mapel_nama), 'kelas_label' => romawi($tingkat) . ' (' . ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam'][$tingkat] . ')',
            'semester' => (int)($sk['semester'] ?? 1), 'tahun' => $sk['tahun'] ?? '', 'hari' => trim((string)$r->hari),
            'waktu' => max(10, min(240, (int)($r->waktu ?: 60))), 'opsi' => (int)$r->opsi === 3 ? 3 : 4,
            'ukuran' => $tingkat <= 2 ? 32 : 26,
        ];
    }

    public function index(Request $r)
    {
        $mapel = mapelKelas();
        $cur = collect($mapel)->firstWhere('id', (int)$r->query('mapel')) ?? ($mapel[0] ?? null);
        $tp = $cur ? arr(DB::table('tp')->where('mapel_id', $cur['id'])->orderBy('jenis')->orderBy('id')->get()) : [];
        return view('soal', ['mapel' => $mapel, 'cur' => $cur, 'tp' => $tp, 'sk' => sekolah(), 'ai' => SoalAI::tersedia()]);
    }

    public function buat(Request $r)
    {
        $r->validate(['mapel' => 'required|integer', 'jenis' => 'required|in:UTS,UAS', 'jml_pg' => 'required|integer|between:0,50', 'jml_uraian' => 'required|integer|between:0,20', 'materi' => 'nullable|string|max:3000'],
            ['mapel.required' => 'Pilih mata pelajaran.']);
        $m = DB::table('mapel')->where('sekolah_id', sid())->where('kelas', kls())->where('id', $r->mapel)->first();
        abort_unless($m, 404);
        $sk = sekolah();
        $r->merge(['mapel_nama' => $m->nama]);
        $meta = $this->meta($r, $sk);

        $tpTerpilih = DB::table('tp')->where('mapel_id', $m->id)->whereIn('id', (array)$r->input('tp', []))->orderBy('jenis')->orderBy('id')->pluck('nama')->all();
        $pg = []; $ur = []; $pesan = null;
        if ($r->mode === 'ai') {
            if (!SoalAI::tersedia()) return back()->withInput()->withErrors(['mode' => 'Kunci API belum diatur di file .env (ANTHROPIC_API_KEY). Pilih "Isi sendiri" atau atur kunci terlebih dahulu.']);
            if (!$tpTerpilih && !trim((string)$r->materi)) return back()->withInput()->withErrors(['tp' => 'Pilih minimal satu TP atau tulis materi yang diujikan.']);
            try {
                $hasil = SoalAI::buat(['jenis_nama' => $meta['jenis'] === 'UTS' ? 'Penilaian Tengah Semester (UTS)' : 'Penilaian Akhir Semester (UAS)',
                    'mapel' => $m->nama, 'tingkat' => kls(), 'semester' => $meta['semester'], 'tp' => $tpTerpilih, 'materi' => $r->materi,
                    'opsi' => $meta['opsi'], 'jml_pg' => (int)$r->jml_pg, 'jml_uraian' => (int)$r->jml_uraian]);
            } catch (\Throwable $e) {
                return back()->withInput()->withErrors(['mode' => $e->getMessage()]);
            }
            $pg = $hasil['pg']; $ur = $hasil['uraian'];
            $pesan = 'Soal selesai dibuat. Periksa dan sunting seperlunya sebelum diunduh.';
        } else {
            for ($i = 0; $i < (int)$r->jml_pg; $i++) $pg[] = ['soal' => '', 'opsi' => array_fill(0, $meta['opsi'], ''), 'kunci' => 'a', 'tp' => ''];
            for ($i = 0; $i < (int)$r->jml_uraian; $i++) $ur[] = ['soal' => '', 'jawaban' => '', 'tp' => ''];
        }
        return view('soal_edit', ['meta' => $meta, 'pg' => $pg, 'ur' => $ur, 'tp' => $tpTerpilih, 'sk' => $sk, 'pesan' => $pesan]);
    }

    public function unduh(Request $r)
    {
        $sk = sekolah();
        $meta = $this->meta($r, $sk);
        $pg = [];
        foreach ((array)$r->input('pg', []) as $q) {
            $opsi = array_map('strval', array_values((array)($q['opsi'] ?? [])));
            if (trim($q['soal'] ?? '') === '' || count(array_filter($opsi, fn($o) => trim($o) !== '')) < 2) continue;
            $pg[] = ['soal' => $q['soal'], 'opsi' => array_slice(array_pad($opsi, $meta['opsi'], ''), 0, $meta['opsi']), 'kunci' => $q['kunci'] ?? 'a', 'tp' => $q['tp'] ?? ''];
        }
        $ur = [];
        foreach ((array)$r->input('ur', []) as $q) if (trim($q['soal'] ?? '') !== '') $ur[] = ['soal' => $q['soal'], 'jawaban' => $q['jawaban'] ?? '', 'tp' => $q['tp'] ?? ''];
        if (!$pg && !$ur) return back()->withInput()->withErrors(['pg' => 'Belum ada soal yang terisi.']);

        $file = SoalDocx::buat(resource_path('templates/soal.docx'), ['sk' => $sk, 'meta' => $meta, 'pg' => $pg, 'uraian' => $ur, 'kunci' => $r->boolean('kunci')]);
        $nama = preg_replace('/[^A-Za-z0-9]+/', '-', $meta['jenis'] . ' ' . $meta['mapel'] . ' Kelas ' . kls()) . '.docx';
        return response()->download($file, $nama)->deleteFileAfterSend(true);
    }
}
