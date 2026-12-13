<?php
use App\Support\AkunDb;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Melengkapi data akun nooraysyah agar kolom nilai persis seperti Excel:
 * kode TP, lingkup materi, nomor kolom (formatif 1-20, sumatif 1-12), dan dua kolom sumatif akhir semester.
 * Nilai yang sudah ada tidak diubah; hanya kolom pelengkap dan pembagian SAS ke slot 1 dan 2 yang dipulihkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $berkas = database_path('data/sdn7-semester1-kelas2a.json');
        $noor = DB::connection('pusat')->table('akun')->where('username', 'nooraysyah')->first();
        if (!is_file($berkas) || !$noor || !AkunDb::ada((int)$noor->id)) return;
        $d = json_decode(file_get_contents($berkas), true);
        $db = AkunDb::sambung((int)$noor->id);   // sekaligus menaikkan skema ke versi terbaru
        $tingkat = (int)$d['kelas']['tingkat'];

        $siswaId = [];
        foreach ($d['siswa'] as $i => $s) $siswaId[$i] = $db->table('siswa')->where('kelas', $tingkat)->where('nis', (string)$s['nis'])->value('id');

        $db->transaction(function () use ($d, $db, $tingkat, $siswaId) {
            foreach ($d['mapel'] as $m) {
                $mid = $db->table('mapel')->where('kelas', $tingkat)->where('nama', $m['nama'])->value('id');
                if (!$mid) continue;
                $paket = $m['is_agama'] ? $m['per_agama'] : ['' => $m];
                foreach ($paket as $agama => $data) {
                    foreach (['F', 'S'] as $jenis) {
                        $q = $db->table('tp')->where('mapel_id', $mid)->where('jenis', $jenis);
                        $agama !== '' ? $q->where('agama', $agama) : $q->whereNull('agama');
                        $ids = $q->orderBy('id')->pluck('id')->all();
                        $json = array_values(array_filter($data['tp'], fn($t) => $t['jenis'] === $jenis));
                        foreach ($json as $k => $t) {
                            if (!isset($ids[$k])) break;
                            $db->table('tp')->where('id', $ids[$k])->update(['kode' => $t['kode'], 'lingkup' => $t['lingkup'], 'urut' => $t['urut']]);
                        }
                    }
                    // Sumatif akhir semester: pulihkan dua kolom (AI dan AJ).
                    foreach ($data['sas'] as $i => $dua) {
                        $sid = $siswaId[$i] ?? null;
                        if (!$sid || (!isset($dua[0]) && !isset($dua[1]))) continue;
                        $db->table('sas')->where('siswa_id', $sid)->where('mapel_id', $mid)->delete();
                        foreach ($dua as $slot => $v) if ($v !== null) $db->table('sas')->insert(['siswa_id' => $sid, 'mapel_id' => $mid, 'slot' => $slot + 1, 'nilai' => $v]);
                    }
                }
            }
        });
    }

    public function down(): void {}
};
