<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sekolah', 'faks')) Schema::table('sekolah', fn (Blueprint $t) => $t->string('faks')->nullable());
        if (!Schema::hasColumn('sekolah', 'kab_jenis')) Schema::table('sekolah', fn (Blueprint $t) => $t->string('kab_jenis')->default('Kabupaten'));

        // Profil SDN 7 Dirgahayu disamakan persis dengan lembar "profil sekolah" di Excel (menimpa isi lama).
        $berkas = database_path('data/sdn7-semester1-kelas2a.json');
        if (!is_file($berkas)) return;
        $d = json_decode(file_get_contents($berkas), true);
        $kunci = fn($n) => mb_strtoupper(preg_replace('/\s+/', ' ', trim((string)$n)));
        $id = null;
        foreach (DB::table('sekolah')->orderBy('id')->get(['id', 'nama']) as $s) if ($kunci($s->nama) === $kunci($d['sekolah']['nama'])) { $id = (int)$s->id; break; }
        if (!$id) return;

        $sk = $d['sekolah'];
        DB::table('sekolah')->where('id', $id)->update([
            'instansi' => $sk['instansi'], 'nama' => $sk['nama'], 'nss' => $sk['nss'], 'npsn' => '', 'alamat' => $sk['alamat'],
            'kelurahan' => $sk['kelurahan'], 'kecamatan' => $sk['kecamatan'], 'kabupaten' => $sk['kabupaten'], 'kab_jenis' => 'Kabupaten',
            'provinsi' => $sk['provinsi'], 'faks' => '', 'kode_pos' => $sk['kode_pos'], 'telp' => '', 'tahun' => $sk['tahun'], 'semester' => $sk['semester'],
            'kepsek' => $sk['kepsek'], 'nip_kepsek' => $sk['nip_kepsek'], 'website' => '', 'email' => $sk['email'],
            'tempat_rapor' => $sk['tempat_rapor'], 'tgl_rapor' => $sk['tgl_rapor'], 'koordinator' => $sk['koordinator'],
        ]);
        DB::table('kelas')->updateOrInsert(['sekolah_id' => $id, 'tingkat' => (int)$d['kelas']['tingkat']],
            ['rombel' => $d['kelas']['rombel'], 'guru' => $d['kelas']['guru'], 'nip_guru' => $d['kelas']['nip_guru']]);
    }

    public function down(): void {}
};
