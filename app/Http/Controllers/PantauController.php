<?php
namespace App\Http\Controllers;

use App\Services\AkunService;
use App\Support\AkunDb;
use Illuminate\Support\Facades\DB;

// Kepala sekolah: melihat (hanya baca) data akun di sekolah yang sama.
class PantauController extends Controller
{
    public function lihat($id, $kelas)
    {
        $kepsek = (int)session('akun_id');
        abort_unless(peranAktor() === AkunService::KEPSEK && AkunService::bisaLihat($kepsek, (int)$id) && AkunDb::ada((int)$id), 403);
        $tingkat = max(1, min(6, (int)$kelas));
        if (!session()->has('asal')) session(['asal' => ['sekolah_id' => session('sekolah_id'), 'kelas' => session('kelas')]]);
        $db = AkunDb::sambung((int)$id, 'tinjau');
        $sekolahId = (int)($db->table('sekolah')->orderBy('id')->value('id') ?: 1);
        session(['kelola_akun_id' => (int)$id, 'kelola_mode' => 'lihat', 'sekolah_id' => $sekolahId, 'kelas' => $tingkat]);
        $nama = AkunService::pusat()->table('akun')->where('id', $id)->value('nama');
        return redirect('/')->with('status', 'Mode lihat (hanya baca): data ' . $nama . ', kelas ' . romawi($tingkat) . '.');
    }
}
