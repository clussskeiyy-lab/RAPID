<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatatanController extends Controller
{
    private function lembar(array $sk): array
    {
        $tabs = ['absensi' => 'Absensi', 'ekskul' => 'Ekstrakurikuler', 'saran' => 'Saran guru'];
        if ($sk['semester'] == 2) $tabs['keputusan'] = kls() === 6 ? 'Kelulusan' : 'Kenaikan kelas';
        return $tabs;
    }

    public function index(Request $r)
    {
        $sk = sekolah();
        $tabs = $this->lembar($sk);
        $aktif = array_key_exists((string)$r->lembar, $tabs) ? $r->lembar : 'absensi';
        return view('catatan', compact('sk', 'tabs', 'aktif') + ['siswa' => arr(DB::table('siswa')
            ->where('sekolah_id', sid())->where('kelas', kls())->whereIn('status_siswa',$aktif==='keputusan' ? ['aktif','lulus'] : ['aktif'])->orderBy('nama')->get())]);
    }

    public function simpan(Request $r)
    {
        $aktif = (string)$r->lembar;
        abort_unless(isset($this->lembar(sekolah())[$aktif]), 422);
        $r->validate(['s' => 'required|array', 's.*.sakit' => 'nullable|integer|min:0', 's.*.izin' => 'nullable|integer|min:0',
            's.*.alpa' => 'nullable|integer|min:0', 's.*.naik' => 'nullable|in:Ya,Tidak', 's.*.catatan' => 'nullable|string']);
        DB::transaction(function () use ($r, $aktif) {
            foreach ($r->input('s', []) as $id => $d) {
                $isi = match ($aktif) {
                    'absensi' => ['sakit' => (int)($d['sakit'] ?? 0), 'izin' => (int)($d['izin'] ?? 0), 'alpa' => (int)($d['alpa'] ?? 0)],
                    'saran' => ['catatan' => $d['catatan'] ?? null],
                    'keputusan' => ['naik' => $d['naik'] ?? null],
                    'ekskul' => [
                        'ekskul' => $d['ekskul'] ?? null, 'ekskul_desk' => $d['ekskul_desk'] ?? null,
                        'ekskul_json' => json_encode(array_values(array_filter(array_slice($d['ekskul_lain'] ?? [], 0, 4),
                            fn($e) => trim((string)($e['nama'] ?? '')) !== '')), JSON_UNESCAPED_UNICODE),
                    ],
                };
                // Status lulus hanya diproses operator setelah persetujuan rapor.
                DB::table('siswa')->where('id', $id)->where('sekolah_id', sid())->where('kelas', kls())
                    ->where('status_siswa','aktif')->update($isi);
            }
        });
        return redirect('/catatan?lembar=' . $aktif)->with('status', 'Lembar kelas berhasil disimpan.');
    }
}
