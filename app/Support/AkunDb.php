<?php
namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Setiap akun punya database SQLite sendiri: database/akun/akun-<id>.sqlite.
 * Database pusat (database.sqlite) hanya menyimpan daftar akun (username dan kata sandi).
 * Versi skema disimpan di PRAGMA user_version dan dinaikkan otomatis saat akun dibuka.
 */
class AkunDb
{
    const VERSI = 4;

    public static function path(int $id): string
    {
        $db = DB::connection('pusat');
        $kode = $db->getSchemaBuilder()->hasTable('periode_akun')
            ? $db->table('periode_akun')->where('akun_id',$id)->where('aktif',1)->value('kode') : null;
        $akhir = $kode ? '-'.$kode : '';
        return database_path("akun/akun-$id$akhir.sqlite");
    }

    public static function ada(int $id): bool { return is_file(self::path($id)); }

    /** Menyambung koneksi 'akun' ke database milik akun tersebut (file dibuat bila belum ada). */
    public static function sambung(int $id, string $koneksi = 'akun'): Connection
    {
        $dir = dirname(self::path($id));
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $file = self::path($id);
        if (!is_file($file)) {
            if (basename($file) !== "akun-$id.sqlite") throw new \RuntimeException('Berkas semester tidak ditemukan.');
            touch($file);
        }
        config(['database.connections.' . $koneksi => ['driver' => 'sqlite', 'database' => $file, 'prefix' => '', 'foreign_key_constraints' => false]]);
        DB::purge($koneksi);
        $c = DB::connection($koneksi);
        self::naikkan($c);
        return $c;
    }

    /** Hanya membuka periode yang terdaftar untuk akun yang sudah diotorisasi. */
    public static function arsip(int $id, string $periode, string $koneksi = 'arsip'): Connection
    {
        $row = DB::connection('pusat')->table('periode_akun')->where('akun_id', $id)->where('periode', $periode)->first();
        abort_unless($row, 404, 'Periode tidak ditemukan.');
        $kode = $row->kode;
        abort_unless($kode === '' || preg_match('/^[a-f0-9]{20}$/D', $kode), 404);
        $file = database_path('akun/akun-'.$id.($kode ? '-'.$kode : '').'.sqlite');
        abort_unless(is_file($file), 404, 'Berkas arsip tidak ditemukan.');
        config(['database.connections.'.$koneksi => ['driver'=>'sqlite','database'=>$file,'prefix'=>'','foreign_key_constraints'=>false]]);
        DB::purge($koneksi);
        $c = DB::connection($koneksi);
        self::naikkan($c);
        return $c;
    }

    /** Dipakai middleware: semua DB::table(...) setelah ini membaca/menulis database akun yang sedang masuk. */
    public static function pakai(int $id): void
    {
        self::sambung($id);
        DB::setDefaultConnection('akun');
    }

    public static function naikkan(Connection $c): void
    {
        $v = (int)($c->selectOne('PRAGMA user_version')->user_version ?? 0);
        if ($v >= self::VERSI) return;
        if ($v < 1) foreach (self::SKEMA_V1 as $sql) $c->unprepared($sql);
        if ($v < 2) {
            // TP: kode (TP1, TP2, ...), lingkup materi, dan nomor kolom seperti lembar mapel di Excel.
            foreach (['kode text', 'lingkup text', 'urut integer'] as $kol) {
                $nama = explode(' ', $kol)[0];
                $ada = array_column($c->select('PRAGMA table_info(tp)'), 'name');
                if (!in_array($nama, $ada)) $c->unprepared('ALTER TABLE tp ADD COLUMN ' . $kol);
            }
            // Sumatif akhir semester punya 2 kolom (AI:AJ di Excel): tambah kolom slot pada tabel sas.
            $kolSas = array_column($c->select('PRAGMA table_info(sas)'), 'name');
            if (!in_array('slot', $kolSas)) {
                $c->unprepared('ALTER TABLE sas RENAME TO sas_lama');
                $c->unprepared('CREATE TABLE "sas" ("siswa_id" integer not null, "mapel_id" integer not null, "slot" integer not null default 1, "nilai" float, primary key ("siswa_id", "mapel_id", "slot"))');
                $c->unprepared('INSERT OR IGNORE INTO sas (siswa_id, mapel_id, slot, nilai) SELECT siswa_id, mapel_id, 1, nilai FROM sas_lama');
                $c->unprepared('DROP TABLE sas_lama');
            }
        }
        if ($v < 3 && !in_array('opsi_rapor', array_column($c->select('PRAGMA table_info(sekolah)'), 'name'))) {
            $c->unprepared('ALTER TABLE sekolah ADD COLUMN opsi_rapor text');
        }
        if ($v < 3 && !in_array('aktif', array_column($c->select('PRAGMA table_info(mapel)'), 'name'))) {
            $c->unprepared('ALTER TABLE mapel ADD COLUMN aktif integer not null default 1');
        }
        if ($v < 4 && !in_array('status_siswa', array_column($c->select('PRAGMA table_info(siswa)'), 'name'))) {
            $c->unprepared("ALTER TABLE siswa ADD COLUMN status_siswa text NOT NULL DEFAULT 'aktif'");
        }
        $c->unprepared('PRAGMA user_version = ' . self::VERSI);
    }

    const SKEMA_V1 = [
        <<<'SQL'
CREATE TABLE IF NOT EXISTS "sekolah" ("id" integer primary key autoincrement not null, "nama" varchar, "npsn" varchar, "alamat" varchar, "kepsek" varchar, "nip_kepsek" varchar, "guru" varchar, "nip_guru" varchar, "kelas" varchar, "tahun" varchar, "semester" integer not null default '1', "instansi" varchar, "nss" varchar, "kode_pos" varchar, "telp" varchar, "kelurahan" varchar, "kecamatan" varchar, "kabupaten" varchar, "provinsi" varchar, "website" varchar, "email" varchar, "koordinator" varchar, "tempat_rapor" varchar, "tgl_rapor" varchar, "kata_capaian" varchar, "pakai_predikat" integer not null default '0', "bobot_f" integer not null default '1', "bobot_s" integer not null default '1', "bobot_as" integer not null default '1', "mode_catatan" varchar not null default 'saran', "faks" varchar, "kab_jenis" varchar not null default 'Kabupaten')
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS "kelas" ("id" integer primary key autoincrement not null, "sekolah_id" integer not null, "tingkat" integer not null, "rombel" varchar, "guru" varchar, "nip_guru" varchar)
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS "siswa" ("id" integer primary key autoincrement not null, "nis" varchar, "nisn" varchar, "nama" varchar, "jk" varchar, "agama" varchar, "ekskul" varchar, "naik" varchar, "ekskul_desk" text, "catatan" text, "sakit" integer not null default '0', "izin" integer not null default '0', "alpa" integer not null default '0', "sekolah_id" integer not null default '1', "kelas" integer not null default '4', "panggilan" varchar, "tempat_lahir" varchar, "tgl_lahir" varchar, "pendidikan_sebelumnya" varchar, "alamat" text, "ayah" varchar, "ibu" varchar, "kerja_ayah" varchar, "kerja_ibu" varchar, "ortu_jalan" varchar, "ortu_kel" varchar, "ortu_kec" varchar, "ortu_kab" varchar, "ortu_prov" varchar, "wali_nama" varchar, "wali_kerja" varchar, "wali_alamat" text, "ekskul_json" text, "induk_json" text)
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS "mapel" ("id" integer primary key autoincrement not null, "nama" varchar not null, "kktp" integer not null default '70', "sekolah_id" integer not null default '1', "kelas" integer not null default '4', "kelompok" varchar, "is_agama" integer not null default '0')
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS "tp" ("id" integer primary key autoincrement not null, "mapel_id" integer not null, "jenis" varchar not null, "nama" varchar not null, "agama" varchar)
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS "nilai" ("siswa_id" integer not null, "tp_id" integer not null, "nilai" float)
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS "sas" ("siswa_id" integer not null, "mapel_id" integer not null, "nilai" float)
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS "p5_projek" ("id" integer primary key autoincrement not null, "sekolah_id" integer not null, "kelas" integer not null, "no" integer not null, "nama" varchar, "deskripsi" text, "sub_json" text)
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS "p5_nilai" ("projek_id" integer not null, "siswa_id" integer not null, "kunci" varchar not null, "level" varchar not null, primary key ("projek_id", "siswa_id", "kunci"))
SQL,
        <<<'SQL'
CREATE TABLE IF NOT EXISTS "p5_catatan" ("projek_id" integer not null, "siswa_id" integer not null, "catatan" text, primary key ("projek_id", "siswa_id"))
SQL,
    ];
}
