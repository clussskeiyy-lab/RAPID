<?php
namespace App\Http\Controllers;

use App\Services\AkunService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Ganti kata sandi sendiri (semua peran). Juga dipakai saat akun diwajibkan mengganti sandi. */
class SandiController extends Controller
{
    public function index()
    {
        return view('sandi', ['wajib' => (int) (akun()['wajib_ganti'] ?? 0) === 1, 'min' => (int) config('rapor.sandi_min', 10)]);
    }

    public function simpan(Request $r)
    {
        $akun = AkunService::pusat()->table('akun')->where('id', (int) session('akun_id'))->first();
        abort_unless($akun, 403);
        $r->validate([
            'sandi_lama' => 'required|string|max:100',
            'sandi_baru' => ['required', 'string', 'max:100', function ($atribut, $nilai, $gagal) use ($akun) {
                if ($m = AkunService::cekSandi((string) $nilai, (string) ($akun->username ?? ''))) $gagal($m);
            }],
            'sandi_baru_ulang' => 'required|same:sandi_baru',
        ], [
            'sandi_lama.required' => 'Kata sandi saat ini wajib diisi.',
            'sandi_baru.required' => 'Kata sandi baru wajib diisi.',
            'sandi_baru_ulang.required' => 'Ulangi kata sandi baru.',
            'sandi_baru_ulang.same' => 'Pengulangan kata sandi baru tidak sama.',
        ]);
        if (!Hash::check($r->sandi_lama, $akun->password ?? '')) return back()->withErrors(['sandi_lama' => 'Kata sandi saat ini salah.']);
        if ($r->sandi_baru === $r->sandi_lama) return back()->withErrors(['sandi_baru' => 'Kata sandi baru harus berbeda dari yang lama.']);
        $data = ['password' => Hash::make($r->sandi_baru), 'updated_at' => now()];
        try {
            AkunService::pusat()->table('akun')->where('id', $akun->id)->update($data + ['wajib_ganti' => 0]);
        } catch (\Throwable $e) {
            AkunService::pusat()->table('akun')->where('id', $akun->id)->update($data);
        }
        Audit::catat('Ganti kata sandi', 'Akun mengganti kata sandinya sendiri.');
        $r->session()->regenerate();
        return redirect('/')->with('status', 'Kata sandi berhasil diganti.');
    }
}
