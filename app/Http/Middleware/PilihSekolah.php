<?php
namespace App\Http\Middleware;

use App\Services\AkunService;
use App\Support\AkunDb;
use Closure;
use Illuminate\Http\Request;

class PilihSekolah
{
    public function handle(Request $request, Closure $next)
    {
        // Serialisasi perubahan lintas database agar finalisasi/pergantian periode tidak berlomba dengan penyimpanan nilai.
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD')) {
            $file=fopen(storage_path('framework/rapid-write.lock'),'c');
            abort_unless($file && flock($file,LOCK_EX),503,'Sistem sedang sibuk.');
            try { return $this->proses($request,$next); } finally { flock($file,LOCK_UN);fclose($file); }
        }
        return $this->proses($request,$next);
    }
    private function proses(Request $request, Closure $next)
    {
        if (!session()->has('akun_id') || !session()->has('sekolah_id') || !session()->has('kelas')) {
            if ($request->is('/') && $request->isMethod('GET')) return response()->view('beranda-publik');
            return redirect('/masuk');
        }
        $id = (int)session('akun_id');
        $akunRow = AkunService::pusat()->table('akun')->where('id', $id)->where('aktif', 1)->first();
        if (!$akunRow) {
            $request->session()->invalidate();
            return redirect('/masuk');
        }
        // Akun yang diminta mengganti kata sandi (akun lama, atau sandi baru dari operator) hanya boleh membuka halaman ganti sandi.
        if ((int) ($akunRow->wajib_ganti ?? 0) === 1 && !$request->is('sandi', 'keluar')) {
            return redirect('/sandi')->with('galat', 'Demi keamanan, ganti kata sandi Anda terlebih dahulu.');
        }
        $dbId = $id;
        // Operator yang mengelola / kepala sekolah yang melihat data akun lain di sekolah yang sama.
        if ($target = (int)session('kelola_akun_id')) {
            $sah = session('kelola_mode') === 'lihat' ? AkunService::bisaLihat($id, $target) : AkunService::bisaKelola($id, $target);
            if ($sah && AkunDb::ada($target)) $dbId = $target;
            else session()->forget(['kelola_akun_id', 'kelola_mode', 'asal']);
        }
        if (!AkunDb::ada($dbId)) { session()->flush(); return redirect('/masuk'); }
        // Mulai dari sini semua query memakai database milik akun yang dikelola (atau akun sendiri).
        AkunDb::pakai($dbId);
        $periode = \App\Services\Penugasan::periode(sekolah());
        if (session()->has('periode_aktif') && session('periode_aktif') !== $periode && !$request->isMethod('GET') && !$request->is('keluar')) {
            return redirect('/')->with('galat','Periode sekolah berubah. Buka ulang formulir sebelum menyimpan.');
        }
        session(['periode_aktif'=>$periode]);
        return $next($request);
    }
}
