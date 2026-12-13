<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function kunci($nama): string { return mb_strtoupper(preg_replace('/\s+/', ' ', trim((string)$nama))); }

    public function up(): void
    {
        // 1. Kolom sistem terbaru: bobot nilai rapor 1:1:1, predikat pada deskripsi, mode catatan guru.
        foreach (['bobot_f' => 1, 'bobot_s' => 1, 'bobot_as' => 1] as $k => $d)
            if (!Schema::hasColumn('sekolah', $k)) Schema::table('sekolah', fn (Blueprint $t) => $t->integer($k)->default($d));
        if (!Schema::hasColumn('sekolah', 'mode_catatan')) Schema::table('sekolah', fn (Blueprint $t) => $t->string('mode_catatan')->default('saran'));
        DB::table('sekolah')->update(['pakai_predikat' => 1]);

        // 2. Satukan sekolah yang namanya sama (mis. "SDN 7 DIRGAHAYU" yang terdaftar tiga kali).
        $this->satukanSekolah();

        // 3. Impor data Excel semester 1 kelas IIA SDN 7 Dirgahayu ke akun nooraysyah (sekali saja).
        $berkas = database_path('data/sdn7-semester1-kelas2a.json');
        if (is_file($berkas) && !DB::table('akun')->where('username', 'nooraysyah')->exists())
            $this->impor(json_decode(file_get_contents($berkas), true));
    }

    public function down(): void {}

    private function isi(string $tabel, int $id, array $data): void
    {
        $row = (array)DB::table($tabel)->where('id', $id)->first();
        $set = [];
        foreach ($data as $k => $v) if (trim((string)($row[$k] ?? '')) === '' && trim((string)$v) !== '') $set[$k] = $v;
        if ($set) DB::table($tabel)->where('id', $id)->update($set);
    }

    private function satukanSekolah(): void
    {
        $grup = [];
        foreach (DB::table('sekolah')->orderBy('id')->get() as $s) $grup[$this->kunci($s->nama)][] = $s;
        foreach ($grup as $daftar) {
            if (count($daftar) < 2) continue;
            usort($daftar, fn($a, $b) => DB::table('siswa')->where('sekolah_id', $b->id)->count() <=> DB::table('siswa')->where('sekolah_id', $a->id)->count() ?: $a->id <=> $b->id);
            $utama = $daftar[0]->id;
            foreach (array_slice($daftar, 1) as $dup) {
                $this->isi('sekolah', $utama, array_diff_key((array)$dup, ['id' => 1]));
                DB::table('siswa')->where('sekolah_id', $dup->id)->update(['sekolah_id' => $utama]);
                DB::table('akun')->where('sekolah_id', $dup->id)->update(['sekolah_id' => $utama]);
                DB::table('mapel')->where('sekolah_id', $dup->id)->update(['sekolah_id' => $utama]);
                foreach (DB::table('kelas')->where('sekolah_id', $dup->id)->get() as $k) {
                    $ada = DB::table('kelas')->where('sekolah_id', $utama)->where('tingkat', $k->tingkat)->first();
                    if ($ada) { $this->isi('kelas', $ada->id, array_diff_key((array)$k, ['id' => 1, 'sekolah_id' => 1, 'tingkat' => 1])); DB::table('kelas')->where('id', $k->id)->delete(); }
                    else DB::table('kelas')->where('id', $k->id)->update(['sekolah_id' => $utama]);
                }
                DB::table('sekolah')->where('id', $dup->id)->delete();
            }
        }
        // Mapel kembar (nama sama pada sekolah dan kelas yang sama): gabungkan TP dan nilai ke satu mapel.
        $kembar = [];
        foreach (DB::table('mapel')->orderBy('id')->get() as $m) $kembar[$m->sekolah_id . '|' . $m->kelas . '|' . $this->kunci($m->nama)][] = $m;
        foreach ($kembar as $daftar) {
            if (count($daftar) < 2) continue;
            usort($daftar, fn($a, $b) => DB::table('tp')->where('mapel_id', $b->id)->count() <=> DB::table('tp')->where('mapel_id', $a->id)->count() ?: $a->id <=> $b->id);
            $utama = $daftar[0]->id;
            foreach (array_slice($daftar, 1) as $dup) {
                DB::table('tp')->where('mapel_id', $dup->id)->update(['mapel_id' => $utama]);
                foreach (DB::table('sas')->where('mapel_id', $dup->id)->get() as $r) {
                    if (DB::table('sas')->where('mapel_id', $utama)->where('siswa_id', $r->siswa_id)->exists()) DB::table('sas')->where('mapel_id', $dup->id)->where('siswa_id', $r->siswa_id)->delete();
                    else DB::table('sas')->where('mapel_id', $dup->id)->where('siswa_id', $r->siswa_id)->update(['mapel_id' => $utama]);
                }
                DB::table('mapel')->where('id', $dup->id)->delete();
            }
        }
    }

    private function impor(array $d): void
    {
        DB::transaction(function () use ($d) {
            $nama = $d['sekolah']['nama'];
            $sekolahId = null;
            foreach (DB::table('sekolah')->orderBy('id')->get(['id', 'nama']) as $s) if ($this->kunci($s->nama) === $this->kunci($nama)) { $sekolahId = (int)$s->id; break; }
            if (!$sekolahId) $sekolahId = DB::table('sekolah')->insertGetId(['nama' => $nama, 'semester' => 1, 'tahun' => $d['sekolah']['tahun']]);
            $this->isi('sekolah', $sekolahId, $d['sekolah']);
            DB::table('sekolah')->where('id', $sekolahId)->update(['semester' => $d['sekolah']['semester'], 'tahun' => $d['sekolah']['tahun'], 'pakai_predikat' => 1,
                'bobot_f' => 1, 'bobot_s' => 1, 'bobot_as' => 1, 'mode_catatan' => 'saran']);

            $tingkat = (int)$d['kelas']['tingkat'];
            $kelas = DB::table('kelas')->where('sekolah_id', $sekolahId)->where('tingkat', $tingkat)->first();
            if (!$kelas) DB::table('kelas')->insert(['sekolah_id' => $sekolahId, 'tingkat' => $tingkat, 'rombel' => $d['kelas']['rombel'], 'guru' => $d['kelas']['guru'], 'nip_guru' => $d['kelas']['nip_guru']]);
            else DB::table('kelas')->where('id', $kelas->id)->update(['rombel' => $d['kelas']['rombel'], 'guru' => $d['kelas']['guru'], 'nip_guru' => $d['kelas']['nip_guru']]);

            // Kelas ini dimulai dari data Excel: ganti isi kelas yang masih kosong data siswanya.
            if (!DB::table('siswa')->where('sekolah_id', $sekolahId)->where('kelas', $tingkat)->exists())
                foreach (DB::table('mapel')->where('sekolah_id', $sekolahId)->where('kelas', $tingkat)->get() as $m) {
                    $tp = DB::table('tp')->where('mapel_id', $m->id)->pluck('id');
                    if ($tp->isEmpty()) DB::table('mapel')->where('id', $m->id)->delete();
                }

            DB::table('akun')->insert(['nama' => $d['akun']['nama'], 'peran' => $d['akun']['peran'], 'username' => $d['akun']['username'],
                'password' => Hash::make($d['akun']['password']), 'sekolah_id' => $sekolahId, 'created_at' => now(), 'updated_at' => now()]);

            $ids = [];
            foreach ($d['siswa'] as $s) {
                $ek = $s['ekskul'] ?? [];
                $row = array_diff_key($s, ['ekskul' => 1]);
                $row += ['sekolah_id' => $sekolahId, 'kelas' => $tingkat,
                    'ekskul' => $ek[0]['nama'] ?? null, 'ekskul_desk' => $ek[0]['desk'] ?? null,
                    'ekskul_json' => json_encode(array_slice($ek, 1), JSON_UNESCAPED_UNICODE)];
                $ids[] = DB::table('siswa')->insertGetId($row);
            }

            foreach ($d['mapel'] as $m) {
                $mid = DB::table('mapel')->insertGetId(['nama' => $m['nama'], 'kktp' => 70, 'sekolah_id' => $sekolahId, 'kelas' => $tingkat,
                    'kelompok' => $m['kelompok'], 'is_agama' => $m['is_agama']]);
                $paket = $m['is_agama'] ? $m['per_agama'] : ['' => $m];
                foreach ($paket as $agama => $data) {
                    foreach ($data['tp'] as $t) {
                        $tid = DB::table('tp')->insertGetId(['mapel_id' => $mid, 'jenis' => $t['jenis'], 'nama' => $t['nama'], 'agama' => $agama ?: null]);
                        foreach ($t['vals'] as $i => $v) {
                            if ($v === null) continue;
                            if ($agama && ($d['siswa'][$i]['agama'] ?? '') !== $agama) continue;
                            DB::table('nilai')->insert(['siswa_id' => $ids[$i], 'tp_id' => $tid, 'nilai' => $v]);
                        }
                    }
                    foreach ($data['sas'] as $i => $v) {
                        if ($v === null || ($agama && ($d['siswa'][$i]['agama'] ?? '') !== $agama)) continue;
                        DB::table('sas')->insert(['siswa_id' => $ids[$i], 'mapel_id' => $mid, 'nilai' => $v]);
                    }
                }
            }
        });
    }
};
