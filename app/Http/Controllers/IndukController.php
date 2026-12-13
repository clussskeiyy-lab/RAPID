<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Buku induk peserta didik dan keterangan pindah sekolah (lembar "Indenitas Buku Induk", "cover B Induk", "Pindah Sekolah" di Excel).
class IndukController extends Controller
{
    const SEKSI = [
        'C. Keterangan tentang diri peserta didik (lanjutan)' => [
            'kewarganegaraan' => 'Kewarganegaraan', 'anak_ke' => 'Anak keberapa', 'saudara_kandung' => 'Jumlah saudara kandung',
            'saudara_tiri' => 'Jumlah saudara tiri', 'saudara_angkat' => 'Jumlah saudara angkat', 'bahasa' => 'Bahasa sehari-hari'],
        'B. Keterangan tempat tinggal' => ['telp' => 'No. telp / HP', 'tinggal_bersama' => 'Bertempat tinggal bersama', 'jarak_km' => 'Jarak tempat tinggal ke sekolah (km)'],
        'C. Keterangan tentang kesehatan' => ['gol_darah' => 'Golongan darah', 'penyakit' => 'Penyakit yang pernah diderita', 'kelainan' => 'Kelainan jasmani',
            'tinggi' => 'Tinggi badan saat diterima (cm)', 'berat' => 'Berat badan saat diterima (kg)'],
        'D. Keterangan tentang pendidikan' => ['asal_murid' => 'Asal murid (rumah tangga / TK)', 'nama_tk' => 'Nama TK', 'alamat_tk' => 'Alamat TK', 'no_sttb' => 'Tanggal dan No. STTB',
            'sekolah_asal' => 'Pindahan dari sekolah (nama sekolah asal)', 'dari_kelas' => 'Dari tingkat / kelas', 'nis_asal' => 'NIS di sekolah asal', 'alasan_pindah_masuk' => 'Alasan pindah',
            'diterima_tgl' => 'Diterima di sekolah ini: tanggal', 'diterima_kelas' => 'Diterima di kelas / tingkat'],
        'E. Keterangan tentang ayah kandung' => ['ayah_lahir' => 'Tahun lahir', 'ayah_agama' => 'Agama', 'ayah_pendidikan' => 'Pendidikan'],
        'F. Keterangan tentang ibu kandung' => ['ibu_lahir' => 'Tahun lahir', 'ibu_agama' => 'Agama', 'ibu_pendidikan' => 'Pendidikan'],
        'G. Keterangan tentang wali' => ['wali_lahir' => 'Tahun lahir', 'wali_agama' => 'Agama', 'wali_pendidikan' => 'Pendidikan', 'wali_hubungan' => 'Hubungan keluarga'],
        'H. Keterangan perkembangan peserta didik' => ['beasiswa_tahun' => 'Menerima beasiswa: tahun', 'beasiswa_dari' => 'Beasiswa dari',
            'keluar_tgl' => 'Meninggalkan sekolah: tanggal', 'kelas_ditinggal' => 'Kelas yang ditinggalkan', 'alasan_keluar' => 'Alasan', 'sekolah_tuju' => 'Sekolah yang dituju',
            'kec_tuju' => 'Kecamatan', 'kab_tuju' => 'Kabupaten / kota', 'prov_tuju' => 'Provinsi', 'tamat_tahun' => 'Tamat belajar / lulus tahun', 'no_ijazah' => 'Nomor ijazah / STL',
            'lanjut_ke' => 'Akan melanjutkan ke', 'berat_akhir' => 'Berat badan (kg)', 'tinggi_akhir' => 'Tinggi badan (cm)'],
    ];

    private function siswa() { return DB::table('siswa')->where('sekolah_id', sid())->where('kelas', kls()); }
    private function gabung($s): array { $s = (array)$s; $s['induk'] = (array)json_decode($s['induk_json'] ?? '{}', true); return $s; }

    public function index()
    {
        return view('induk', ['siswa' => arr($this->siswa()->orderBy('nama')->get())]);
    }

    public function edit($id)
    {
        $s = $this->siswa()->where('id', $id)->first();
        abort_unless($s, 404);
        return view('induk_edit', ['s' => $this->gabung($s), 'seksi' => self::SEKSI]);
    }

    public function simpan(Request $r, $id)
    {
        abort_unless($this->siswa()->where('id', $id)->exists(), 404);
        $nilai = [];
        foreach (self::SEKSI as $f) foreach ($f as $k => $_) $nilai[$k] = trim((string)$r->input("i.$k", ''));
        DB::table('siswa')->where('id', $id)->update(['induk_json' => json_encode($nilai, JSON_UNESCAPED_UNICODE)]);
        return redirect('/buku-induk')->with('status', 'Data buku induk disimpan.');
    }

    public function cetak($id = null)
    {
        $q = $this->siswa()->orderBy('nama');
        if ($id !== null) $q->where('id', $id);
        $daftar = array_map(fn($s) => $this->gabung($s), $q->get()->all());
        abort_unless($daftar, 404);
        return view('induk_cetak', ['daftar' => $daftar, 'seksi' => self::SEKSI, 'sk' => sekolah()]);
    }

    public function pindah($id)
    {
        $s = $this->siswa()->where('id', $id)->first();
        abort_unless($s, 404);
        return view('pindah', ['s' => $this->gabung($s), 'sk' => sekolah()]);
    }
}
