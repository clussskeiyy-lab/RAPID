<?php
namespace App\Http\Controllers;

use App\Services\Penugasan;
use App\Services\SoalAI;
use App\Services\SoalDocx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

class SoalController extends Controller
{
    // Guru mapel memakai database rombel penugasan, bukan database akun pribadinya.
    // Daftar pilihan tidak membaca nilai siswa; hanya katalog mapel aktif.
    private function daftarTugas()
    {
        return Penugasan::katalogGuru((int)session('akun_id'))
            ->sortBy([['kelas', 'asc'], ['rombel', 'asc'], ['mapel', 'asc'], ['wali', 'asc']])->values();
    }

    private function bukaTugas(Request $r, int $id): object
    {
        $t = Penugasan::aktif()->where('t.guru_id', (int)session('akun_id'))->where('t.id', $id)->first();
        abort_unless($t, 403, 'Penugasan mengajar ini tidak tersedia untuk akun Anda.');
        Penugasan::bukaKelas((int)$t->wali_id, (int)$t->kelas);
        $m = DB::table('mapel')->where('sekolah_id', sid())->where('kelas', kls())
            ->where('aktif', 1)->where('id', $t->mapel_id)->first();
        abort_unless($m, 403, 'Mata pelajaran sudah tidak aktif.');
        $t->mapel = $m->nama;
        $r->attributes->set('tugas_soal', $t);
        return $t;
    }

    private function meta(Request $r, array $sk): array
    {
        $tingkat = kls();
        return [
            'jenis' => $r->jenis === 'UAS' ? 'UAS' : 'UTS',
            'mapel' => trim((string)$r->mapel_nama), 'kelas_label' => romawi($tingkat) . ' (' . ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam'][$tingkat] . ')' . ($r->attributes->get('tugas_soal') && !empty($sk['rombel']) ? ' ' . $sk['rombel'] : ''),
            'semester' => (int)($sk['semester'] ?? 1), 'tahun' => $sk['tahun'] ?? '', 'hari' => trim((string)$r->hari),
            'waktu' => max(10, min(240, (int)($r->waktu ?: 60))), 'opsi' => (int)$r->opsi === 3 ? 3 : 4,
            'ukuran' => $tingkat <= 2 ? 32 : 26,
        ];
    }

    public function index(Request $r)
    {
        $guruMapel = peranEfektif() === 'Guru Mapel';
        $daftarTugas = $guruMapel ? $this->daftarTugas() : collect();
        $tugasSoal = null;
        if ($guruMapel) {
            $id = (int)$r->query('tugas', $r->old('tugas', $daftarTugas->first()->id ?? 0));
            if ($id) $tugasSoal = $this->bukaTugas($r, $id);
            $mapel = $tugasSoal ? [['id' => $tugasSoal->mapel_id, 'nama' => $tugasSoal->mapel]] : [];
        } else {
            $mapel = mapelKelas();
        }
        $cur = collect($mapel)->firstWhere('id', (int)$r->query('mapel', $r->old('mapel'))) ?? ($mapel[0] ?? null);
        $tp = $cur ? arr(DB::table('tp')->where('mapel_id', $cur['id'])->orderBy('jenis')->orderBy('id')->get()) : [];
        return view('soal', ['mapel' => $mapel, 'cur' => $cur, 'tp' => $tp, 'sk' => sekolah(), 'ai' => SoalAI::tersedia(), 'guruMapel' => $guruMapel, 'daftarTugas' => $daftarTugas, 'tugasSoal' => $tugasSoal]);
    }

    public function buat(Request $r)
    {
        $r->validate(['mapel' => 'required|integer', 'jenis' => 'required|in:UTS,UAS', 'jml_pg' => 'required|integer|between:0,50', 'jml_uraian' => 'required|integer|between:0,20', 'materi' => 'nullable|string|max:3000'],
            ['mapel.required' => 'Pilih mata pelajaran.']);
        $tugasSoal = null;
        if (peranEfektif() === 'Guru Mapel') {
            $tugasSoal = $this->bukaTugas($r, $r->integer('tugas'));
            abort_unless((int)$r->mapel === (int)$tugasSoal->mapel_id, 403, 'Mata pelajaran tidak sesuai penugasan.');
        }
        $m = DB::table('mapel')->where('sekolah_id', sid())->where('kelas', kls())->where('id', $r->mapel)->where('aktif', 1)->first();
        abort_unless($m, 404);
        $sk = sekolah();
        $r->merge(['mapel_nama' => $m->nama]);
        $meta = $this->meta($r, $sk);

        $tpTerpilih = DB::table('tp')->where('mapel_id', $m->id)->whereIn('id', (array)$r->input('tp', []))->orderBy('jenis')->orderBy('id')->pluck('nama')->all();
        $pg = []; $ur = []; $pesan = null;
        if ($r->mode === 'ai') {
            if (!SoalAI::tersedia()) return back()->withInput()->withErrors(['mode' => 'Kunci API belum diatur di file .env (GEMINI_API_KEY). Pilih "Isi sendiri" atau atur kunci terlebih dahulu.']);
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
        return view('soal_edit', ['meta' => $meta, 'pg' => $pg, 'ur' => $ur, 'tp' => $tpTerpilih, 'sk' => $sk, 'pesan' => $pesan, 'sertakanKunci' => true, 'tugasSoal' => $tugasSoal]);
    }

    // Ekspor berasal dari editor hasil POST /soal/buat. Redirect back() akan
    // mengirim GET ke URL POST tersebut (405) dan membuang isi penyuntingan.
    private function galatUnduh(Request $r, array $sk, array $meta, string $pesan, int $status = 422)
    {
        $errors = (new ViewErrorBag())->put('default', new MessageBag(['pg' => $pesan]));
        return response()->view('soal_edit', [
            'meta' => $meta, 'sk' => $sk, 'tp' => [], 'pesan' => null,
            'pg' => array_values((array)$r->input('pg', [])),
            'ur' => array_values((array)$r->input('ur', [])),
            'sertakanKunci' => $r->boolean('kunci'), 'errors' => $errors,
            'tugasSoal' => $r->attributes->get('tugas_soal'),
        ], $status);
    }

    public function unduh(Request $r)
    {
        if (peranEfektif() === 'Guru Mapel') {
            // Periksa kembali penugasan ketika ekspor; jangan percaya nama mapel/kelas dari browser.
            $t = $this->bukaTugas($r, $r->integer('tugas'));
            abort_unless($r->integer('mapel') === (int)$t->mapel_id, 403, 'Mata pelajaran tidak sesuai penugasan.');
            $r->merge(['mapel_nama' => $t->mapel]);
        }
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
        if (!$pg && !$ur) return $this->galatUnduh($r, $sk, $meta,
            'Belum ada soal yang lengkap. Isi pertanyaan dan minimal dua pilihan jawaban, atau satu pertanyaan uraian.');

        $kurang = [];
        if (!class_exists(\ZipArchive::class)) $kurang[] = 'zip';
        if (!class_exists(\DOMDocument::class)) $kurang[] = 'dom/xml';
        if ($kurang) return $this->galatUnduh($r, $sk, $meta,
            'Ekspor Word belum tersedia. Aktifkan ekstensi PHP ' . implode(' dan ', $kurang) . ' pada php.ini server, lalu jalankan ulang server. Soal Anda tetap ada di bawah.', 503);
        try {
            $file = SoalDocx::buat(resource_path('templates/soal.docx'), ['sk' => $sk, 'meta' => $meta, 'pg' => $pg, 'uraian' => $ur, 'kunci' => $r->boolean('kunci')]);
        } catch (\Throwable $e) {
            report($e);
            return $this->galatUnduh($r, $sk, $meta, 'File Word gagal dibuat. Periksa templat soal dan log server. Soal Anda tetap ada di bawah dan dapat diunduh ulang.', 500);
        }
        $nama = preg_replace('/[^A-Za-z0-9]+/', '-', $meta['jenis'] . ' ' . $meta['mapel'] . ' Kelas ' . kls() . ($r->attributes->get('tugas_soal') ? ($sk['rombel'] ?? '') : '')) . '.docx';
        return response()->download($file, $nama)->deleteFileAfterSend(true);
    }
}
