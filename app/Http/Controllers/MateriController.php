<?php

namespace App\Http\Controllers;

use App\Support\KolomTp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MateriController extends Controller
{
    private const AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Budha', 'Konghucu'];

    private function konteks(Request $r): array
    {
        $mapel = mapelKelas();
        $cur = $r->filled('mapel') ? collect($mapel)->firstWhere('id', (int)$r->mapel) : ($mapel[0] ?? null);
        abort_if($r->filled('mapel') && !$cur, 404);
        $agamaList = [];
        if ($cur && $cur['is_agama']) {
            $terdaftar = DB::table('siswa')->where('status_siswa', 'aktif')->where('sekolah_id', sid())->where('kelas', kls())->whereNotNull('agama')->distinct()->pluck('agama')->all();
            $agamaList = array_values(array_unique(array_filter(array_merge($terdaftar, self::AGAMA))));
        }
        $agama = $agamaList ? ($r->agama ?: $agamaList[0]) : null;
        abort_if($agama && !in_array($agama, $agamaList, true), 422);
        return compact('mapel', 'cur', 'agamaList', 'agama');
    }

    private function kolom(array $mapel, ?string $agama, string $jenis): array
    {
        $q = DB::table('tp')->where('mapel_id', $mapel['id'])->where('jenis', $jenis);
        if ($mapel['is_agama']) $q->where(fn($w) => $w->whereNull('agama')->orWhere('agama', $agama));
        return KolomTp::susun($q->orderBy('id')->get());
    }

    public function index(Request $r)
    {
        $data = $this->konteks($r);
        $kolom = [];
        foreach (['F', 'S'] as $jenis) {
            $kolom[$jenis] = $data['cur'] ? $this->kolom($data['cur'], $data['agama'], $jenis) : [];
        }
        return view('materi', $data + ['kolom' => $kolom]);
    }

    public function simpan(Request $r)
    {
        $r->validate(['mapel' => 'required|integer', 'jenis' => 'required|in:F,S',
            'baris' => 'required|array', 'baris.*.nama' => 'nullable|string|max:1500',
            'baris.*.kode' => 'nullable|string|max:40', 'baris.*.lingkup' => 'nullable|string|max:500']);
        $ctx = $this->konteks($r);
        $jenis = $r->jenis;
        DB::transaction(function () use ($r, $ctx, $jenis) {
            $rows = $this->kolom($ctx['cur'], $ctx['agama'], $jenis);
            foreach ($r->baris as $slot => $d) {
                $lama = $rows[$slot] ?? null;
                abort_unless((int)$slot >= 1 && ((int)$slot <= KolomTp::batas($jenis) || $lama), 422);
                $nama = trim($d['nama'] ?? '');
                if ($nama === '') {
                    if ($lama) throw \Illuminate\Validation\ValidationException::withMessages(['baris' => "Nama kolom $slot harus diisi. Hapus kolom melalui Input nilai."]);
                    continue;
                }
                $isi = ['nama' => $nama, 'kode' => $jenis === 'F' ? (($d['kode'] ?? '') ?: "TP$slot") : null,
                    'lingkup' => $jenis === 'S' ? $nama : ($d['lingkup'] ?? null), 'urut' => $slot];
                if ($lama) DB::table('tp')->where('id', $lama->id)->update($isi);
                else DB::table('tp')->insert($isi + ['jenis' => $jenis, 'mapel_id' => $ctx['cur']['id'], 'agama' => $ctx['agama']]);
            }
        });
        return back()->with('status', 'Lingkup materi dan tujuan pembelajaran disimpan.');
    }
}
