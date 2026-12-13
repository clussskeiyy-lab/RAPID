<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Support\AkunDb;
use App\Support\Audit;
use App\Support\Cadangan;
use App\Services\AkunService;

class GerbangController extends Controller
{
    const PERAN = AkunService::PERAN;
    // Mapel dasar kurikulum terbaru (sama dengan lembar KKM Excel). IPAS hanya untuk kelas 3-6.
    public static function mapelDasar(int $tingkat): array
    {
        $m = [['Pendidikan Agama dan Budi Pekerti', null, 1], ['Pendidikan Pancasila dan Kewarganegaraan', null, 0],
              ['Bahasa Indonesia', null, 0], ['Matematika', null, 0]];
        if ($tingkat >= 3) $m[] = ['Ilmu Pengetahuan Alam dan Sosial', null, 0];
        return array_merge($m, [['Seni Rupa', 'seni', 0], ['Pendidikan Jasmani, Olahraga dan Kesehatan', null, 0], ['Bahasa Inggris', null, 0]]);
    }

    // Pastikan sebuah kelas (tingkat 1-6) punya baris profil dan daftar mapel dasar.
    public static function siapkanKelas(int $sekolahId, int $tingkat): void
    {
        if (!DB::table('kelas')->where('sekolah_id', $sekolahId)->where('tingkat', $tingkat)->exists())
            DB::table('kelas')->insert(['sekolah_id' => $sekolahId, 'tingkat' => $tingkat]);
        if (!DB::table('mapel')->where('sekolah_id', $sekolahId)->where('kelas', $tingkat)->exists())
            foreach (self::mapelDasar($tingkat) as [$nama, $kel, $agama])
                DB::table('mapel')->insert(['nama' => $nama, 'kktp' => 70, 'sekolah_id' => $sekolahId, 'kelas' => $tingkat, 'kelompok' => $kel, 'is_agama' => $agama]);
    }

    /** Pendaftaran mandiri hanya dibuka saat belum ada akun sama sekali (pengaturan awal) atau bila diizinkan lewat .env. */
    public static function pendaftaranBuka(): bool
    {
        if (config('rapor.pendaftaran_terbuka')) return true;
        try {
            return DB::connection('pusat')->table('akun')->count() === 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function index()
    {
        if (!request()->boolean('akun') && !session()->has('errors')) {
            return response()->view('beranda-publik');
        }
        $buka = self::pendaftaranBuka();
        return view('masuk', ['peran' => self::PERAN, 'daftarBuka' => $buka, 'awal' => $buka && !config('rapor.pendaftaran_terbuka')]);
    }

    public function mulai(Request $r)
    {
        if ($r->input('mode_akun') === 'daftar') {
            if (!self::pendaftaranBuka()) {
                Audit::catat('Pendaftaran ditolak', 'Percobaan mendaftar saat pendaftaran mandiri ditutup.');
                return redirect('/masuk?akun=1')->withErrors(['username' => 'Pendaftaran mandiri ditutup. Minta operator sekolah untuk membuatkan akun Anda.']);
            }
            return $this->daftar($r);
        }
        return $this->masuk($r);
    }

    private function masuk(Request $r)
    {
        $r->validate([
            'username' => 'required|string|max:40',
            'password' => 'required|string|max:100',
            'kelas' => 'nullable|integer|between:1,6',
        ], ['username.required' => 'Username wajib diisi.', 'password.required' => 'Kata sandi wajib diisi.', 'kelas.between' => 'Kelas harus antara 1 sampai 6.']);

        $username = Str::lower(trim($r->username));
        $kunci = 'masuk:' . $username . '|' . $r->ip();
        $maks = max(3, (int) config('rapor.maks_gagal_masuk', 5));
        if (RateLimiter::tooManyAttempts($kunci, $maks)) {
            $menit = max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60));
            return back()->withInput($r->except('password'))->withErrors(['username' => "Terlalu banyak percobaan masuk yang gagal. Coba lagi sekitar $menit menit lagi."]);
        }

        $pusat = DB::connection('pusat');
        $akun = $pusat->table('akun')->where('username', $username)->first();
        if ($akun) $benar = Hash::check($r->password, $akun->password ?? '');
        else { Hash::make($r->password); $benar = false; }   // waktu proses sama agar username tidak bisa ditebak

        if (!$benar) {
            RateLimiter::hit($kunci, max(1, (int) config('rapor.kunci_menit', 15)) * 60);
            Audit::catat('Gagal masuk', 'Username: ' . mb_substr($username, 0, 40), $akun ? (int) $akun->id : null);
            return back()->withInput($r->except('password'))->withErrors(['username' => 'Username atau kata sandi salah.']);
        }
        if ((int) ($akun->aktif ?? 1) !== 1)
            return back()->withInput($r->except('password'))->withErrors(['username' => 'Akun ini dinonaktifkan oleh operator sekolah.']);
        RateLimiter::clear($kunci);

        $akunId = (int) $akun->id;
        $db = AkunDb::sambung($akunId);
        $sekolahId = (int) ($db->table('sekolah')->orderBy('id')->value('id') ?: 0);
        if (!$sekolahId) { $db->table('sekolah')->insert(['id' => 1, 'nama' => 'Sekolah', 'semester' => 1]); $sekolahId = 1; }

        Audit::catat('Masuk', 'Berhasil masuk.', $akunId);
        Cadangan::jikaPerlu();
        return $this->bukaSesi($r, $akunId, $sekolahId, $akun->peran !== 'Wali Kelas');
    }

    private function daftar(Request $r)
    {
        $awal = !config('rapor.pendaftaran_terbuka');   // pengaturan awal: hanya untuk operator sekolah pertama
        if ($awal) $r->merge(['akun_peran' => AkunService::OPERATOR]);
        $usernameBaru = Str::lower(trim((string) $r->reg_username));
        $r->validate([
            'mode_akun' => 'required|in:masuk,daftar',
            'kelas' => 'nullable|integer|between:1,6',
            'akun_nama' => 'required|string|max:80',
            'akun_peran' => 'nullable|in:' . implode(',', self::PERAN),
            'reg_username' => ['required', 'string', 'min:4', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:pusat.akun,username'],
            'reg_password' => ['required', 'string', 'max:100', function ($atribut, $nilai, $gagal) use ($usernameBaru) {
                if ($m = AkunService::cekSandi((string) $nilai, $usernameBaru)) $gagal($m);
            }],
            'sekolah_nama' => 'required|string|max:120',
        ], [
            'akun_nama.required' => 'Nama lengkap wajib diisi.',
            'reg_username.required' => 'Username wajib diisi.', 'reg_username.min' => 'Username minimal 4 karakter.',
            'reg_username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, dan strip.',
            'reg_username.unique' => 'Username sudah dipakai.',
            'reg_password.required' => 'Kata sandi wajib diisi.',
            'sekolah_nama.required' => 'Nama sekolah wajib diisi.',
        ]);

        $pusat = DB::connection('pusat');
        // Satu sekolah punya satu operator. Akun operator/kepala sekolah hanya bisa mendaftar sendiri untuk sekolah yang belum punya akun;
        // untuk sekolah yang sudah punya operator, akun guru dibuat oleh operatornya.
        $jadiOperator = in_array($r->akun_peran, AkunService::TANPA_KELAS);   // operator dan kepala sekolah
        $spid = AkunService::sekolahPusat($r->sekolah_nama, false);
        if ($spid && $jadiOperator && AkunService::jumlahAkun($spid) > 0)
            return back()->withInput($r->except('reg_password'))->withErrors(['sekolah_nama' => 'Sekolah ini sudah memiliki akun. Operator dan kepala sekolah untuk sekolah yang sudah terdaftar dibuat oleh pengelola server (php artisan operator:buat) atau oleh operator sekolah.']);
        if ($spid && !$jadiOperator && AkunService::adaOperator($spid))
            return back()->withInput($r->except('reg_password'))->withErrors(['sekolah_nama' => 'Sekolah ini sudah memiliki operator. Minta operator sekolah untuk membuatkan akun Anda.']);
        $spid = $spid ?: AkunService::sekolahPusat($r->sekolah_nama, true);
        // Akun baru = database baru yang kosong, berisi satu sekolah milik akun itu sendiri.
        $akunId = (int) $pusat->table('akun')->insertGetId([
            'nama' => trim($r->akun_nama), 'peran' => $r->akun_peran ?: 'Wali Kelas',
            'username' => $usernameBaru, 'password' => Hash::make($r->reg_password),
            'sekolah_id' => 1, 'sekolah_pusat_id' => $spid, 'aktif' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $db = AkunDb::sambung($akunId);
        $db->table('sekolah')->insert(['id' => 1, 'nama' => trim($r->sekolah_nama), 'tahun' => $r->tahun ?: '2026/2027', 'semester' => 1, 'bobot_f' => 1, 'bobot_s' => 1, 'bobot_as' => 1, 'pakai_predikat' => 1]);
        Audit::catat($awal ? 'Pengaturan awal: operator dibuat' : 'Pendaftaran akun', 'Akun ' . $usernameBaru . ' (' . ($r->akun_peran ?: 'Wali Kelas') . ')', $akunId);
        return $this->bukaSesi($r, $akunId, 1, ($r->akun_peran ?: 'Wali Kelas') !== 'Wali Kelas');
    }

    /** Memulai sesi. Wali kelas tanpa pilihan kelas membuka kelas dengan siswa terbanyak (bisa diganti dari bagian atas aplikasi). */
    private function bukaSesi(Request $r, int $akunId, int $sekolahId, bool $tanpaKelas)
    {
        AkunDb::pakai($akunId);
        if ($tanpaKelas) $tingkat = 1;   // operator sekolah tidak punya kelas; kelas 1 hanya nilai bawaan internal
        else {
            $tingkat = (int) $r->input('kelas');
            if ($tingkat < 1 || $tingkat > 6) {
                $ring = AkunService::ringkasan($akunId);
                if ($ring) { arsort($ring); $tingkat = (int) array_key_first($ring); } else $tingkat = 1;
            }
        }
        self::siapkanKelas($sekolahId, $tingkat);
        $r->session()->regenerate();
        session(['akun_id' => $akunId, 'sekolah_id' => $sekolahId, 'kelas' => $tingkat]);
        session()->forget(['kelola_akun_id', 'kelola_mode', 'asal', 'periode_aktif']);
        $nama = DB::connection('pusat')->table('akun')->where('id', $akunId)->value('nama');
        return redirect('/')->with('status', 'Selamat datang, ' . $nama . '.');
    }

    // Pindah kelas 1-6 tanpa keluar akun.
    public function ganti(Request $r)
    {
        $r->validate(['kelas' => 'required|integer|between:1,6']);
        self::siapkanKelas(sid(), (int)$r->kelas);
        session(['kelas' => (int)$r->kelas]);
        return redirect('/')->with('status', 'Kelas ' . romawi($r->kelas) . ' dibuka.');
    }

    public function keluar(Request $r)
    {
        if (session('akun_id')) Audit::catat('Keluar', 'Keluar dari aplikasi.');
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/masuk');
    }
}
