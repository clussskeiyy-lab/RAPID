<?php
namespace App\Http\Middleware;

use App\Services\AkunService;
use App\Services\Penugasan;
use Closure;
use Illuminate\Http\Request;

class MapelOperator
{
    public function handle(Request $r, Closure $next)
    {
        $op = AkunService::operatorDari((int)session('akun_id'));
        $wali = Penugasan::akunSekolah($op, ['Wali Kelas'])->where('id', $r->route('wali'))->first();
        abort_unless($wali, 404);
        $kelas = (int)$r->route('kelas');
        Penugasan::bukaKelas($wali->id, $kelas);
        if (!$r->isMethod('GET')) { \App\Services\AlurRapor::kunci((int)$wali->id,$kelas); Penugasan::kunciMapel((int)$wali->id,$kelas); }
        $r->attributes->set('mapel_url', "/operator/mapel/$wali->id/$kelas");
        $r->attributes->set('wali_mapel', $wali->nama);
        $r->route()->forgetParameter('wali');
        $r->route()->forgetParameter('kelas');
        return $next($r);
    }
}
