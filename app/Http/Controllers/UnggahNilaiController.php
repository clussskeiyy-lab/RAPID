<?php
namespace App\Http\Controllers;

use App\Services\NilaiImpor;
use App\Services\NilaiWorkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UnggahNilaiController extends Controller
{
    private function agamaDaftar(): array
    {
        return array_values(array_unique(array_filter(DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls())->where('status_siswa','aktif')->pluck('agama')->all())));
    }

    private function pilih(Request $r): array
    {
        $mapel = mapelKelas();
        $cur = collect($mapel)->firstWhere('id', (int)$r->query('mapel', $r->input('mapel'))) ?? ($mapel[0] ?? null);
        $agamaList = $this->agamaDaftar();
        $agama = null;
        if ($cur && $cur['is_agama']) { $a = $r->query('agama', $r->input('agama')); $agama = in_array($a, $agamaList) ? $a : ($agamaList[0] ?? null); }
        return [$mapel, $cur, $agamaList, $agama];
    }

    public function index(Request $r)
    {
        [$mapel, $cur, $agamaList, $agama] = $this->pilih($r);
        return view('nilai_unggah', ['mapel' => $mapel, 'cur' => $cur, 'agamaList' => $agamaList, 'agama' => $agama, 'hasil' => session('hasil'), 'lembarAsli' => $cur ? NilaiWorkbook::lembar($cur, $agama) : [], 'sk' => sekolah()]);
    }

    public function templat(Request $r)
    {
        [, $cur, , $agama] = $this->pilih($r);
        abort_unless($cur, 404);
        if (!class_exists(\ZipArchive::class) || !class_exists(\DOMDocument::class)) return back()->withErrors(['berkas'=>'Aktifkan ekstensi PHP zip dan dom/xml, lalu jalankan ulang server.']);
        $file = NilaiImpor::templat((int)$cur['id'], $agama);
        $nama = 'Templat-nilai-' . preg_replace('/[^A-Za-z0-9]+/', '-', $cur['nama'] . ($agama ? ' ' . $agama : '') . ' Kelas ' . kls()) . '.xlsx';
        return response()->download($file, $nama)->deleteFileAfterSend(true);
    }

    public function unggah(Request $r)
    {
        $r->validate(['berkas' => 'required|file|max:8192|extensions:xlsx,xlsm,csv,txt', 'mapel' => 'required|integer'],
            ['berkas.required' => 'Pilih berkas Excel atau CSV terlebih dahulu.', 'berkas.mimes' => 'Berkas harus berformat .xlsx, .xlsm, atau .csv.', 'berkas.max' => 'Ukuran berkas maksimal 8 MB.']);
        [, $cur, , $agama] = $this->pilih($r);
        abort_unless($cur && $cur['id'] == $r->mapel, 404);
        try {
            $hasil = $r->filled('lembar')
                ? NilaiWorkbook::impor($r->file('berkas')->getRealPath(), $cur, $agama, (string)$r->lembar)
                : NilaiImpor::impor($r->file('berkas')->getRealPath(), (int)$cur['id'], $agama, $r->boolean('kosongkan'));
        } catch (\Throwable $e) {
            return redirect('/nilai/unggah?mapel=' . $cur['id'] . ($agama ? '&agama=' . urlencode($agama) : ''))->withErrors(['berkas' => $e->getMessage()]);
        }
        return redirect('/nilai/unggah?mapel=' . $cur['id'] . ($agama ? '&agama=' . urlencode($agama) : ''))->with('hasil', $hasil)
            ->with('status', 'Unggah selesai: ' . $hasil['ubah'] . ' nilai disimpan.');
    }
}
