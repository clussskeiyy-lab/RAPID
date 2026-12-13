<?php
use App\Support\AkunDb;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Memisahkan data lama: tiap akun mendapat database sendiri (database/akun/akun-<id>.sqlite).
 * Data di database pusat TIDAK dihapus (jadi cadangan) tetapi tidak dipakai lagi oleh aplikasi.
 *
 * Aturan pembagian data kelas:
 *  - akun nooraysyah mendapat profil sekolah dan data kelas 2 (hasil impor Excel),
 *  - akun lain di sekolah yang sama mendapat data sekolahnya tanpa data kelas 2 milik Noor Aysyah,
 *  - akun di sekolah lain mendapat seluruh data sekolahnya.
 */
return new class extends Migration
{
    private function baris($q): array { return $q->get()->map(fn($r) => (array)$r)->all(); }

    private function salin($dst, string $tabel, array $rows): void
    {
        foreach (array_chunk($rows, 20) as $paket) $dst->table($tabel)->insert($paket);
    }

    public function up(): void
    {
        $pusat = DB::connection('pusat');
        $berkas = database_path('data/sdn7-semester1-kelas2a.json');
        $roster = [];
        if (is_file($berkas)) foreach (json_decode(file_get_contents($berkas), true)['siswa'] as $s) $roster[] = (string)$s['nis'];
        $noor = $pusat->table('akun')->where('username', 'nooraysyah')->first();
        $sekolahNoor = $noor ? (int)$noor->sekolah_id : 0;

        foreach ($pusat->table('akun')->whereNotNull('sekolah_id')->orderBy('id')->get() as $akun) {
            $id = (int)$akun->id; $sid = (int)$akun->sekolah_id;
            if (AkunDb::ada($id)) {
                $ada = AkunDb::sambung($id);
                if ($ada->table('sekolah')->exists()) continue;   // sudah dipisah sebelumnya
            }
            if (!$pusat->table('sekolah')->where('id', $sid)->exists()) continue;

            // Kelas mana yang boleh disalin ke akun ini.
            $kelasBoleh = null;   // null = semua
            $kelasBuang = [];
            if ($noor && $id === (int)$noor->id) $kelasBoleh = [2];
            elseif ($sid === $sekolahNoor && $roster && $pusat->table('siswa')->where('sekolah_id', $sid)->where('kelas', 2)->whereIn('nis', $roster)->exists()) $kelasBuang = [2];
            $kelasOk = fn($k) => ($kelasBoleh === null || in_array((int)$k, $kelasBoleh)) && !in_array((int)$k, $kelasBuang);

            $dst = AkunDb::sambung($id);
            $dst->transaction(function () use ($pusat, $dst, $sid, $kelasOk) {
                $this->salin($dst, 'sekolah', $this->baris($pusat->table('sekolah')->where('id', $sid)));
                $kelas = array_values(array_filter($this->baris($pusat->table('kelas')->where('sekolah_id', $sid)), fn($k) => $kelasOk($k['tingkat'])));
                $this->salin($dst, 'kelas', $kelas);
                $siswa = array_values(array_filter($this->baris($pusat->table('siswa')->where('sekolah_id', $sid)), fn($k) => $kelasOk($k['kelas'])));
                $this->salin($dst, 'siswa', $siswa);
                $mapel = array_values(array_filter($this->baris($pusat->table('mapel')->where('sekolah_id', $sid)), fn($k) => $kelasOk($k['kelas'])));
                $this->salin($dst, 'mapel', $mapel);
                $idSiswa = array_column($siswa, 'id'); $idMapel = array_column($mapel, 'id');
                $tp = $idMapel ? $this->baris($pusat->table('tp')->whereIn('mapel_id', $idMapel)) : [];
                $this->salin($dst, 'tp', $tp);
                $idTp = array_column($tp, 'id');
                foreach (array_chunk($idSiswa, 200) as $paket) {
                    if (!$idTp) break;
                    $this->salin($dst, 'nilai', array_values(array_filter($this->baris($pusat->table('nilai')->whereIn('siswa_id', $paket)), fn($n) => in_array($n['tp_id'], $idTp))));
                    $this->salin($dst, 'sas', array_values(array_filter($this->baris($pusat->table('sas')->whereIn('siswa_id', $paket)), fn($n) => in_array($n['mapel_id'], $idMapel))));
                }
                $projek = array_values(array_filter($this->baris($pusat->table('p5_projek')->where('sekolah_id', $sid)), fn($k) => $kelasOk($k['kelas'])));
                $this->salin($dst, 'p5_projek', $projek);
                if ($projek) {
                    $idP = array_column($projek, 'id');
                    $this->salin($dst, 'p5_nilai', $this->baris($pusat->table('p5_nilai')->whereIn('projek_id', $idP)));
                    $this->salin($dst, 'p5_catatan', $this->baris($pusat->table('p5_catatan')->whereIn('projek_id', $idP)));
                }
            });
        }
    }

    public function down(): void {}
};
