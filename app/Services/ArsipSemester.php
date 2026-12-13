<?php
namespace App\Services;

use App\Support\AkunDb;
use Illuminate\Support\Facades\DB;

final class ArsipSemester
{
    public static function daftar(?int $id = null): array
    {
        $id = $id ?? (int)(session('kelola_akun_id') ?: session('akun_id'));
        $aktif = Penugasan::periode(sekolah());
        $pusat = DB::connection('pusat');
        if (!$pusat->getSchemaBuilder()->hasTable('periode_akun')) return [$aktif];
        $arsip = $pusat->table('periode_akun')->where('akun_id',$id)->orderByDesc('periode')->pluck('periode')->all();
        return array_values(array_unique(array_merge([$aktif], $arsip)));
    }

    public static function buka(?int $id = null): void
    {
        $daftar = self::daftar($id);
        $pilih = request()->query('periode') ?: $daftar[0];
        abort_unless(is_string($pilih) && in_array($pilih, $daftar, true), 404);
        request()->attributes->set('daftar_periode', $daftar);
        request()->attributes->set('pilih_periode', $pilih);
        if ($pilih === $daftar[0]) return;
        $id = $id ?? (int)(session('kelola_akun_id') ?: session('akun_id'));
        $c = AkunDb::arsip($id, $pilih);
        DB::setDefaultConnection('arsip');
        request()->attributes->set('arsip_periode', $pilih);
        request()->attributes->set('sekolah_tugas', (int)$c->table('sekolah')->orderBy('id')->value('id'));
    }
}
