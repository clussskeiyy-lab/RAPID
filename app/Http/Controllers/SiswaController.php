<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SiswaController extends Controller
{
    // Seluruh kolom identitas seperti lembar "IDENTITAS SISWA" di Excel.
    const DASAR = ['nis', 'nisn', 'nama', 'panggilan', 'jk', 'agama'];
    const LENGKAP = ['nis', 'nisn', 'nama', 'panggilan', 'jk', 'agama', 'tempat_lahir', 'tgl_lahir', 'pendidikan_sebelumnya', 'alamat',
        'ayah', 'ibu', 'kerja_ayah', 'kerja_ibu', 'ortu_jalan', 'ortu_kel', 'ortu_kec', 'ortu_kab', 'ortu_prov', 'wali_nama', 'wali_kerja', 'wali_alamat'];

    private function milik($id) { return DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls())->where('id', $id); }

    public function index()
    {
        \App\Services\ArsipSemester::buka();
        $q = DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls());
        $status = request('status_siswa', 'aktif');
        if (in_array($status, ['aktif','nonaktif','lulus'], true)) $q->where('status_siswa', $status);
        return view('siswa.index', ['siswa' => arr($q->orderBy('nama')->get())]);
    }
    public function store(Request $r)
    {
        DB::table('siswa')->insert($r->only(self::DASAR) + ['sekolah_id' => sid(), 'kelas' => kls()]);
        return redirect('/siswa')->with('status', 'Data siswa berhasil ditambahkan.');
    }
    public function edit($id) { abort_unless($this->milik($id)->exists(), 404); return view('siswa.edit', ['s' => (array)$this->milik($id)->first()]); }
    public function update(Request $r, $id)
    {
        abort_unless($this->milik($id)->exists(), 404);
        $this->milik($id)->update($r->only(self::LENGKAP) + $r->validate(['status_siswa'=>'sometimes|required|in:aktif,nonaktif,lulus']));
        return redirect('/siswa')->with('status', 'Perubahan data siswa berhasil disimpan.');
    }
    public function destroy($id)
    {
        abort_unless($this->milik($id)->exists(), 404);
        $this->milik($id)->where('status_siswa','aktif')->update(['status_siswa'=>'nonaktif']);
        return redirect('/siswa')->with('status', 'Siswa dinonaktifkan. Identitas dan nilai tetap tersimpan.');
    }
}
