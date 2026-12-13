<?php
namespace App\Services;

use App\Support\AkunDb;
use Illuminate\Support\Facades\DB;

final class ArsipRapor
{
    public static function akun(): int
    {
        return (int)(session('kelola_akun_id') ?: session('akun_id'));
    }

    public static function daftar(int $id): array
    {
        $pusat = AkunService::pusat();
        $aktif = Penugasan::periode(sekolah());
        $hasil = [$aktif => ['kode'=>null, 'aktif'=>true]];
        if (!$pusat->getSchemaBuilder()->hasTable('periode_akun')) return $hasil;
        foreach ($pusat->table('periode_akun')->where('akun_id',$id)->orderByDesc('periode')->get() as $p) {
            $kode = (string)$p->kode;
            if ($kode !== '' && !preg_match('/^[a-f0-9]+$/D', $kode)) continue;
            $file = database_path('akun/akun-'.$id.($kode !== '' ? '-'.$kode : '').'.sqlite');
            if (!is_file($file)) continue;
            if ($p->aktif) { $hasil[$aktif] = ['kode'=>$kode,'aktif'=>true]; continue; }
            $hasil[$p->periode] = ['kode'=>$kode,'aktif'=>false];
        }
        return $hasil;
    }

    public static function buka(int $id, array $daftar, string $periode): void
    {
        abort_unless(isset($daftar[$periode]), 404, 'Periode belum tersimpan.');
        $p = $daftar[$periode];
        if (!$p['aktif']) {
            $kode = $p['kode'];
            $file = database_path('akun/akun-'.$id.($kode !== '' ? '-'.$kode : '').'.sqlite');
            abort_unless(is_file($file), 404, 'File arsip tidak tersedia.');
            config(['database.connections.arsip_rapor'=>['driver'=>'sqlite','database'=>$file,'prefix'=>'','foreign_key_constraints'=>false]]);
            DB::purge('arsip_rapor');
            $c = DB::connection('arsip_rapor');
            AkunDb::naikkan($c);
            $c->unprepared('PRAGMA query_only = ON');
            DB::setDefaultConnection('arsip_rapor');
            request()->attributes->set('arsip_baca', true);
        }
        request()->attributes->set('periode_rapor', $periode);
        $sid = DB::table('sekolah')->orderBy('id')->value('id');
        abort_unless($sid, 404, 'Profil sekolah tidak tersedia.');
        request()->attributes->set('sekolah_tugas',(int)$sid);
    }
}
