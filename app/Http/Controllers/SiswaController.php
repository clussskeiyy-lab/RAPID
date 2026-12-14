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

    private function validasi(Request $r, ?int $id=null): void {
        $r->validate(['nama'=>'required|string|max:180','nis'=>'nullable|string|max:40','nisn'=>'nullable|digits:10']);
        $wali=(int)(session('kelola_akun_id') ?: session('akun_id'));
        foreach (\App\Services\AlurRapor::akunSekolah() as $w) {
            if (!\App\Support\AkunDb::ada($w->id)) continue;
            $db=\App\Support\AkunDb::sambung($w->id,'cek_siswa');
            foreach (['nis','nisn'] as $f) if ($r->filled($f)) {
                $q=$db->table('siswa')->where($f,trim($r->input($f)));
                if ((int)$w->id===$wali && $id) $q->where('id','<>',$id);
                if ($q->exists()) throw \Illuminate\Validation\ValidationException::withMessages([$f=>strtoupper($f).' sudah digunakan siswa lain di sekolah.']);
            }
        }
    }
    private function milik($id) { return DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls())->where('id', $id); }

    public function index() { return view('siswa.index', ['siswa' => arr(DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls())->where('status_siswa','aktif')->orderBy('nama')->get())]); }
    public function store(Request $r)
    {
        $this->validasi($r);
        DB::table('siswa')->insert($r->only(self::DASAR) + ['sekolah_id' => sid(), 'kelas' => kls()]);
        return redirect('/siswa')->with('status', 'Data siswa berhasil ditambahkan.');
    }
    public function edit($id) { abort_unless($this->milik($id)->exists(), 404); return view('siswa.edit', ['s' => (array)$this->milik($id)->first()]); }
    public function update(Request $r, $id)
    {
        abort_unless($this->milik($id)->exists(),404);
        $r->validate(['status_siswa'=>'sometimes|required|in:aktif,nonaktif,lulus']);
        $this->validasi($r,(int)$id);
        if ($r->status_siswa==='lulus' || $this->milik($id)->value('status_siswa')==='lulus') return back()->withErrors(['status_siswa'=>'Status alumni dikelola melalui kelulusan massal operator.']);
        $this->milik($id)->update($r->only(self::LENGKAP) + $r->only('status_siswa'));
        return redirect('/siswa')->with('status', 'Perubahan data siswa berhasil disimpan.');
    }
    public function destroy($id)
    {
        abort_unless($this->milik($id)->exists(),404);
        abort_if($this->milik($id)->value('status_siswa')==='lulus',422,'Alumni tidak dapat dinonaktifkan ulang.');
        $this->milik($id)->update(['status_siswa'=>'nonaktif']);
        return redirect('/siswa/arsip')->with('status','Siswa dinonaktifkan. Identitas dan nilai tetap tersimpan.');
    }
}
