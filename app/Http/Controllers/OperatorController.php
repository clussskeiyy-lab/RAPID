<?php
namespace App\Http\Controllers;

use App\Services\AkunService;
use App\Support\AkunDb;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Support\Audit;
use App\Services\Penugasan;

// Operator sekolah: mengelola akun di sekolah yang sama dan membuka data akun itu sebagai wali kelas / guru kelas.
// Semua query di sini memakai database pusat (AkunService::pusat()); jangan memakai DB::table() biasa.
class OperatorController extends Controller
{
    private function operator(): object { return AkunService::operatorDari((int)session('akun_id')); }

    private function milik(int $id): object
    {
        $a = AkunService::pusat()->table('akun')->where('id', $id)->where('sekolah_pusat_id', $this->operator()->sekolah_pusat_id)->first();
        abort_unless($a, 404);
        return $a;
    }

    public function index()
    {
        $op = $this->operator();
        $sekolah = AkunService::pusat()->table('sekolah_pusat')->where('id', $op->sekolah_pusat_id)->first();
        $akun = [];
        foreach (AkunService::pusat()->table('akun')->where('sekolah_pusat_id', $op->sekolah_pusat_id)->orderByRaw("case when peran = 'Operator Sekolah' then 0 else 1 end")->orderBy('nama')->get() as $a) {
            $a = (array)$a;
            $a['ringkas'] = AkunService::ringkasan((int)$a['id']);
            $a['rombel'] = $a['peran'] === 'Wali Kelas' ? Penugasan::rombelWali((int)$a['id']) : [];
            $a['label_peran'] = $a['peran'] === 'Wali Kelas' ? Penugasan::labelWali($a['rombel']) : $a['peran'];
            $akun[] = $a;
        }
        AkunDb::pakai((int)session('kelola_akun_id') ?: (int)session('akun_id'));   // kembalikan koneksi data ke akun yang sedang dibuka

        // Riwayat perubahan sekolah ini (100 terakhir).
        $audit = [];
        try {
            $audit = AkunService::pusat()->table('log_audit')->where('sekolah_pusat_id', $op->sekolah_pusat_id)->orderByDesc('id')->limit(100)->get()->map(fn ($x) => (array)$x)->all();
        } catch (\Throwable $e) {
        }

        // Daftar periksa persiapan sekolah.
        $wali = array_filter($akun, fn ($a) => $a['peran'] === 'Wali Kelas' && $a['aktif']);
        $guru = array_filter($akun, fn ($a) => $a['peran'] === 'Guru Mapel' && $a['aktif']);
        $tugas = 0;
        try {
            if ($guru) $tugas = AkunService::pusat()->table('tugas_mengajar')->whereIn('guru_id', array_column($guru, 'id'))->count();
        } catch (\Throwable $e) {
        }
        $siap = [
            ['Akun Wali Kelas dibuat', count($wali) > 0, 'Buat minimal satu akun Wali Kelas pada formulir di bawah.'],
            ['Data siswa sudah terisi', (bool)array_filter($wali, fn ($a) => !empty($a['ringkas'])), 'Wali kelas mengisi Data siswa, atau pakai tombol "Buka data" untuk mengisinya.'],
            ['Tugas mengajar dibagikan', !$guru || $tugas > 0, 'Buka Pembagian tugas mengajar untuk wali kelas atau guru mapel.'],
            ['Mode debug dimatikan', !config('app.debug'), 'Ubah APP_DEBUG=false pada berkas .env agar galat tidak membuka rincian server.'],
        ];
        return view('operator', ['sekolah' => $sekolah, 'akun' => $akun, 'peran' => AkunService::PERAN, 'saya' => (int)session('akun_id'), 'audit' => $audit, 'siap' => $siap]);
    }

    public function simpan(Request $r)
    {
        $op = $this->operator();
        $r->validate([
            'nip'=>'nullable|string|max:40', 'nama' => 'required|string|max:80', 'peran' => 'required|in:' . implode(',', AkunService::PERAN),
            'username' => ['required', 'string', 'min:4', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:pusat.akun,username'],
            'password' => ['required', 'string', 'max:100', function ($atribut, $nilai, $gagal) use ($r) {
                if ($m = AkunService::cekSandi((string)$nilai, (string)$r->username)) $gagal($m);
            }],
        ], ['username.unique' => 'Username sudah dipakai.', 'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, dan strip.',
            'username.min' => 'Username minimal 4 karakter.']);
        $sp = AkunService::pusat()->table('sekolah_pusat')->where('id', $op->sekolah_pusat_id)->first();
        $baru = AkunService::buat(['nama' => $r->nama, 'username' => $r->username, 'password' => $r->password, 'peran' => $r->peran, 'nama_sekolah' => $sp->nama], (int)$op->sekolah_pusat_id, (int)$op->id);
        AkunService::pusat()->table('akun')->where('id',$baru)->update(['nip'=>$r->nip]);
        // Sandi awal dari operator diganti oleh pemilik akun pada saat pertama masuk.
        try { AkunService::pusat()->table('akun')->where('id', $baru)->update(['wajib_ganti' => 1]); } catch (\Throwable $e) {}
        Audit::catat('Buat akun', 'Akun ' . mb_strtolower(trim($r->username)) . ' (' . $r->peran . ')');
        AkunDb::pakai((int)session('kelola_akun_id') ?: (int)session('akun_id'));
        return redirect('/operator')->with('status', 'Akun ' . $r->nama . ' dibuat dengan database sendiri.');
    }

    public function ubah(Request $r, $id)
    {
        $a = $this->milik((int)$id);
        $r->validate(['nip'=>'nullable|string|max:40', 'nama' => 'required|string|max:80', 'peran' => 'required|in:' . implode(',', AkunService::PERAN),
            'password' => ['nullable', 'string', 'max:100', function ($atribut, $nilai, $gagal) use ($a) {
                if ($m = AkunService::cekSandi((string)$nilai, (string)($a->username ?? ''))) $gagal($m);
            }]]);
        $saya = (int)session('akun_id') === (int)$a->id;
        // Operator tidak boleh menurunkan atau menonaktifkan dirinya sendiri.
        $peran = $saya ? AkunService::OPERATOR : $r->peran;
        if ($a->peran==='Wali Kelas' && $peran!=='Wali Kelas' && (AkunDb::sambung((int)$a->id,'cek_peran')->table('siswa')->exists() || AkunService::pusat()->table('periode_akun')->where('akun_id',$a->id)->exists())) {
            return back()->withErrors(['peran'=>'Akun ini menyimpan arsip siswa. Nonaktifkan akun tanpa mengubah perannya.']);
        }
        $data = ['nip'=>$r->nip, 'nama' => trim($r->nama), 'peran' => $peran, 'aktif' => $saya ? 1 : ($r->boolean('aktif') ? 1 : 0), 'updated_at' => now()];
        if ($r->filled('password')) $data['password'] = Hash::make($r->password);
        AkunService::pusat()->transaction(function () use ($a, $data) {
            if ($data['peran'] !== $a->peran) {
                $tugas = AkunService::pusat()->table('tugas_mengajar');
                if ($data['peran'] !== 'Wali Kelas') (clone $tugas)->where('wali_id',$a->id)->delete();
                if (!in_array($data['peran'],Penugasan::GURU,true)) $tugas->where('guru_id',$a->id)->delete();
            }
            AkunService::pusat()->table('akun')->where('id', $a->id)->update($data);
        });
        if ($r->filled('password') && !$saya) {
            try { AkunService::pusat()->table('akun')->where('id', $a->id)->update(['wajib_ganti' => 1]); } catch (\Throwable $e) {}
        }
        Audit::catat('Ubah akun', 'Akun ' . $a->username . ': peran ' . $peran . ($data['aktif'] ? '' : ', dinonaktifkan') . ($r->filled('password') ? ', kata sandi direset' : ''));
        return redirect('/operator')->with('status', 'Akun ' . $r->nama . ' diperbarui.');
    }

    public function hapus($id)
    {
        $a = $this->milik((int)$id);
        if ((int)$a->id === (int)session('akun_id')) return redirect('/operator')->withErrors(['hapus' => 'Akun operator yang sedang dipakai tidak bisa dihapus.']);
        if ((int)session('kelola_akun_id') === (int)$a->id) session()->forget(['kelola_akun_id', 'kelola_mode', 'asal']);
        if ($a->peran === 'Wali Kelas' && (AkunDb::sambung((int)$a->id,'cek_hapus')->table('siswa')->exists() || AkunService::pusat()->table('periode_akun')->where('akun_id',$a->id)->exists())) {
            AkunService::pusat()->table('akun')->where('id',$a->id)->update(['aktif'=>0]);
            Audit::catat('Nonaktifkan akun','Arsip siswa dipertahankan untuk '.$a->username);
            return redirect('/operator')->with('status','Akun dinonaktifkan; arsip siswa dan nilai tidak dihapus.');
        }
        Audit::catat('Hapus akun', 'Akun ' . $a->username . ' (' . $a->peran . ') beserta seluruh datanya');
        AkunService::hapus((int)$a->id);
        AkunDb::pakai((int)session('kelola_akun_id') ?: (int)session('akun_id'));
        return redirect('/operator')->with('status', 'Akun ' . $a->nama . ' dan seluruh datanya dihapus.');
    }

    // Mulai mengelola data sebuah akun (sebagai wali kelas / guru kelas pada kelas yang dipilih).
    public function kelola($id)
    {
        $a = $this->milik((int)$id);
        abort_unless(AkunDb::ada((int)$a->id), 404);
        if (!session()->has('asal')) session(['asal' => ['sekolah_id' => session('sekolah_id'), 'kelas' => session('kelas')]]);
        AkunDb::pakai((int)$a->id);
        $db = \Illuminate\Support\Facades\DB::connection('akun');
        $sekolahId = (int)($db->table('sekolah')->orderBy('id')->value('id') ?: 1);
        // Kelas dipilih otomatis: kelas dengan siswa terbanyak milik akun itu (bila belum ada siswa, kelas yang sudah diberi nama guru, atau kelas 1).
        $ring = AkunService::ringkasan((int)$a->id);
        if ($ring) { arsort($ring); $tingkat = (int)array_key_first($ring); }
        else {
            $rombel = $a->peran === 'Wali Kelas' ? array_filter(Penugasan::rombelWali((int)$a->id), fn ($kode) => $kode !== '') : [];
            $tingkat = (int)(array_key_first($rombel) ?? ($db->table('kelas')->where('sekolah_id', $sekolahId)->whereNotNull('guru')->orderBy('tingkat')->value('tingkat') ?: 1));
        }
        AkunDb::pakai((int)$a->id);
        GerbangController::siapkanKelas($sekolahId, $tingkat);
        session(['kelola_akun_id' => (int)$a->id, 'kelola_mode' => 'kelola', 'sekolah_id' => $sekolahId, 'kelas' => $tingkat]);
        return redirect('/')->with('status', 'Anda sedang mengelola data ' . $a->nama . ' (kelas ' . romawi($tingkat) . ').');
    }

    public function selesai()
    {
        $asal = session('asal');
        session()->forget(['kelola_akun_id', 'kelola_mode', 'asal']);
        if ($asal) session(['sekolah_id' => $asal['sekolah_id'], 'kelas' => $asal['kelas']]);
        return peranAktor() === AkunService::OPERATOR ? redirect('/operator')->with('status', 'Kembali ke akun operator.') : redirect('/')->with('status', 'Kembali ke dashboard Anda.');
    }
}
