<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Membatasi halaman menurut peran akun (config/peran.php) dan memberlakukan mode hanya-baca untuk kepala sekolah. */
class BatasPeran
{
    public function handle(Request $request, Closure $next)
    {
        $peran = peranEfektif();
        $segmen = (string)($request->segment(1) ?? '');
        if (!boleh($segmen)) {
            $pesan = 'Menu ini tidak tersedia untuk peran ' . $peran . '.';
            return $request->isMethod('GET') ? redirect('/')->with('galat', $pesan) : abort(403, $pesan);
        }
        if (modeLihat() && !in_array($request->method(), ['GET', 'HEAD']) && !in_array($segmen, ['kelola', 'keluar', 'sandi'])) {
            return redirect()->back()->with('galat', 'Mode lihat: kepala sekolah hanya dapat melihat data, perubahan tidak disimpan.');
        }
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD') && $peran==='Wali Kelas' && in_array($segmen,['siswa','nilai','catatan','mapel','projek','buku-induk','profil'],true)) {
            $wali=(int)(session('kelola_akun_id') ?: session('akun_id'));
            \App\Services\AlurRapor::kunci($wali,kls());
            if ($segmen==='nilai') {
                $mapel=(int)$request->input('mapel');
                if ($request->is('nilai/tp/*/hapus')) $mapel=(int)\Illuminate\Support\Facades\DB::table('tp')->where('id',$request->segment(3))->value('mapel_id');
                \App\Services\Penugasan::kunciMapel($wali,kls(),$mapel ?: null);
            } elseif ($segmen==='mapel') {
                \App\Services\Penugasan::kunciMapel($wali,kls());
            }
        }
        return $next($request);
    }
}
