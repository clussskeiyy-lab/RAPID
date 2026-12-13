<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Setiap kolom dicek dulu, jadi aman dijalankan pada database yang sudah berisi data.
    private function tambah(string $tabel, array $kolom): void
    {
        foreach ($kolom as $nama => $tipe) {
            if (Schema::hasColumn($tabel, $nama)) continue;
            Schema::table($tabel, function (Blueprint $t) use ($nama, $tipe) {
                if ($tipe === 'int0') $t->integer($nama)->default(0);
                elseif ($tipe === 'text') $t->text($nama)->nullable();
                else $t->string($nama)->nullable();
            });
        }
    }

    public function up(): void
    {
        // Profil sekolah selengkap lembar "profil sekolah" di Excel.
        $this->tambah('sekolah', [
            'instansi' => 'str', 'nss' => 'str', 'kode_pos' => 'str', 'telp' => 'str', 'kelurahan' => 'str', 'kecamatan' => 'str',
            'kabupaten' => 'str', 'provinsi' => 'str', 'website' => 'str', 'email' => 'str', 'koordinator' => 'str',
            'tempat_rapor' => 'str', 'tgl_rapor' => 'str',
            'kata_capaian' => 'str',       // penguasaan | pemahaman
            'pakai_predikat' => 'int0',    // 1 = kalimat awal deskripsi mengikuti rentang predikat
        ]);
        // Identitas peserta didik selengkap lembar "IDENTITAS SISWA".
        $this->tambah('siswa', [
            'panggilan' => 'str', 'tempat_lahir' => 'str', 'tgl_lahir' => 'str', 'pendidikan_sebelumnya' => 'str', 'alamat' => 'text',
            'ayah' => 'str', 'ibu' => 'str', 'kerja_ayah' => 'str', 'kerja_ibu' => 'str',
            'ortu_jalan' => 'str', 'ortu_kel' => 'str', 'ortu_kec' => 'str', 'ortu_kab' => 'str', 'ortu_prov' => 'str',
            'wali_nama' => 'str', 'wali_kerja' => 'str', 'wali_alamat' => 'text',
            'ekskul_json' => 'text',       // ekskul ke-2 sampai ke-5: [{nama, desk}, ...]
        ]);
        // Mata pelajaran: kelompok (umum | seni | mulok) dan penanda mapel agama.
        $this->tambah('mapel', ['kelompok' => 'str', 'is_agama' => 'int0']);
        $this->tambah('tp', ['agama' => 'str']);   // TP khusus agama tertentu (null = untuk semua)

        DB::table('mapel')->where('nama', 'like', 'Pendidikan Agama%')->update(['is_agama' => 1]);
        DB::table('mapel')->whereIn('nama', ['Seni dan Budaya'])->whereNull('kelompok')->update(['kelompok' => 'seni']);
        DB::table('mapel')->whereIn('nama', ['Bahasa Banjar', 'BTQ'])->whereNull('kelompok')->update(['kelompok' => 'mulok']);
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom agar data yang sudah terisi tetap aman.
    }
};
