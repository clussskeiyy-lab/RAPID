<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Lembar "KKM" di Excel: daftar mata pelajaran, KKTP, rentang predikat, dan gaya kalimat deskripsi.
class MapelController extends Controller
{
    private function milik($id) { return DB::table('mapel')->where('sekolah_id', sid())->where('kelas', kls())->where('id', $id); }

    public function index() { return view('mapel', ['mapel' => mapelKelas(true), 'sk' => sekolah()]); }

    public function tambah(Request $r)
    {
        $r->validate(['nama' => 'required|string|max:120', 'kelompok' => 'nullable|in:umum,seni,mulok']);
        if (DB::table('mapel')->where('sekolah_id',sid())->where('kelas',kls())->whereRaw('lower(trim(nama)) = lower(?)',[trim($r->nama)])->exists())
            return back()->withErrors(['nama'=>'Mata pelajaran sudah ada. Aktifkan melalui tabel.']);
        DB::table('mapel')->insert(['nama' => trim($r->nama), 'kktp' => 70, 'sekolah_id' => sid(), 'kelas' => kls(),
            'kelompok' => in_array($r->kelompok, ['seni', 'mulok']) ? $r->kelompok : null, 'is_agama' => $r->boolean('is_agama') ? 1 : 0]);
        return redirect(request()->attributes->get('mapel_url', '/mapel'))->with('status', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function simpan(Request $r)
    {
        $r->validate([
            'sangat_baik' => 'required|integer|between:3,100|gt:baik',
            'baik' => 'required|integer|between:2,99|gt:cukup',
            'cukup' => 'required|integer|between:1,98',
        ]);
        DB::transaction(function () use ($r) {
            foreach ((array)$r->input('m', []) as $id => $d) {
                if (!$this->milik($id)->exists() || trim($d['nama'] ?? '') === '') continue;
                $this->milik($id)->update(['nama' => trim($d['nama']), 'kktp' => max(0, min(100, (int)($d['kktp'] ?? 70))),
                    'aktif' => !empty($d['aktif']) ? 1 : 0, 'kelompok' => in_array($d['kelompok'] ?? '', ['seni', 'mulok']) ? $d['kelompok'] : null]);
            }
            DB::table('sekolah')->where('id', sid())->update([
                'opsi_rapor' => json_encode([
                    'panggilan' => $r->boolean('panggilan'), 'kktp' => $r->boolean('kktp'),
                    'projek' => $r->boolean('projek'),
                    'batas' => [(int)$r->sangat_baik, (int)$r->baik, (int)$r->cukup],
                ]),
                'kata_capaian' => $r->kata_capaian === 'pemahaman' ? 'pemahaman' : 'penguasaan',
                'pakai_predikat' => $r->boolean('pakai_predikat') ? 1 : 0,
                'bobot_f' => max(0, min(10, (int)$r->input('bobot_f', 1))), 'bobot_s' => max(0, min(10, (int)$r->input('bobot_s', 1))),
                'bobot_as' => max(0, min(10, (int)$r->input('bobot_as', 1))),
                'mode_catatan' => in_array($r->mode_catatan, ['saran', 'ranking10', 'ranking']) ? $r->mode_catatan : 'saran']);
        });
        return redirect(request()->attributes->get('mapel_url', '/mapel'))->with('status', 'Pengaturan mata pelajaran berhasil disimpan.');
    }

    public function hapus($id)
    {
        if ($this->milik($id)->exists()) {
            $tp = DB::table('tp')->where('mapel_id', $id)->pluck('id');
            DB::table('nilai')->whereIn('tp_id', $tp)->delete();
            DB::table('tp')->where('mapel_id', $id)->delete();
            DB::table('sas')->where('mapel_id', $id)->delete();
            $this->milik($id)->delete();
        }
        return redirect(request()->attributes->get('mapel_url', '/mapel'))->with('status', 'Mata pelajaran berhasil dihapus.');
    }
}
