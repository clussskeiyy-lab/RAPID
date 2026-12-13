<?php
namespace Tests\Feature;

use App\Services\AkunService;
use App\Support\AkunDb;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PenugasanGuruTest extends TestCase
{
    private string $sementara;
    private int $operator;
    private int $wali;
    private int $guru;
    private int $guruLain;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sementara = sys_get_temp_dir().'/rapid-uji-'.bin2hex(random_bytes(8));
        mkdir($this->sementara);
        $migrasi = database_path('migrations/2026_12_02_000000_penugasan_guru.php');
        $baru = database_path('migrations/2026_12_08_000000_riwayat_tugas.php');
        mkdir($this->sementara.'/data');
        copy(database_path('data/p5-dimensi.json'),$this->sementara.'/data/p5-dimensi.json');
        $this->app->useDatabasePath($this->sementara);
        config(['app.key'=>'base64:'.base64_encode(random_bytes(32)), 'database.connections.pusat.database'=>':memory:']);
        DB::purge('pusat');
        $db = AkunService::pusat();
        $db->statement('CREATE TABLE sekolah_pusat (id INTEGER PRIMARY KEY, nama TEXT, kunci TEXT UNIQUE, created_at TEXT)');
        $db->statement('CREATE TABLE akun (id INTEGER PRIMARY KEY, nama TEXT, username TEXT, password TEXT, peran TEXT, sekolah_id INTEGER, sekolah_pusat_id INTEGER, aktif INTEGER, created_at TEXT, updated_at TEXT)');
        (require $migrasi)->up();
        (require $baru)->up();
        $sp = AkunService::sekolahPusat('Sekolah Uji');
        foreach (['operator'=>'Operator Sekolah', 'wali'=>'Wali Kelas', 'guru'=>'Guru Mapel', 'guruLain'=>'Wali Kelas'] as $akun => $peran) {
            $this->$akun = AkunService::buat(['nama'=>$akun,'username'=>$akun,'password'=>'contoh123','peran'=>$peran,'nama_sekolah'=>'Sekolah Uji'], $sp);
        }
    }

    protected function tearDown(): void
    {
        foreach (['tinjau','akun','pusat'] as $nama) DB::purge($nama);
        File::deleteDirectory($this->sementara);
        parent::tearDown();
    }

    private function masuk(int $id, int $kelas = 1): void
    {
        $this->withSession(['akun_id'=>$id, 'sekolah_id'=>1, 'kelas'=>$kelas]);
    }

    public function test_guru_menulis_ke_rapor_wali_dan_akses_dapat_dicabut(): void
    {
        $this->masuk($this->operator);
        $alamat = '/operator/mapel/'.$this->wali.'/2';
        $this->post('/operator/mapel', ['wali'=>$this->wali, 'kelas'=>2])->assertRedirect($alamat);
        $this->post($alamat, ['nama'=>'BTA', 'kelompok'=>'mulok'])->assertRedirect($alamat);
        $this->get($alamat)->assertOk()->assertSee('BTA');
        $db = AkunDb::sambung($this->wali, 'tinjau');
        $mid = $db->table('mapel')->where('nama','BTA')->value('id');
        $sid = $db->table('siswa')->insertGetId(['nama'=>'Siswa Contoh', 'sekolah_id'=>1, 'kelas'=>2]);
        $this->post('/profil', ['nama'=>'Sekolah Bersama','semester'=>2,'kab_jenis'=>'Kabupaten'])->assertRedirect('/profil');
        $url = '/operator/tugas?guru='.$this->guru;
        $versi = $this->get($url)->assertOk()->viewData('versi');
        $this->post('/operator/tugas', ['guru'=>$this->guru,'versi'=>$versi,'pilih'=>[$this->wali.'/2/'.$mid]])->assertRedirect($url);
        $tugas = AkunService::pusat()->table('tugas_mengajar')->value('id');
        $lembar = '/mengajar/'.$tugas;
        $nilai = ['mapel'=>$mid, 'kktp'=>0, 'sas'=>[$sid=>[1=>87]]];

        $this->masuk($this->guruLain);
        $this->post($lembar, $nilai)->assertForbidden();
        $this->masuk($this->guru);
        $this->get('/')->assertOk()->assertSee('Kelas mengajar saya')->assertSee('BTA')->assertSee('Sekolah Bersama');
        $this->get($lembar)->assertOk()->assertSee('Siswa Contoh');
        $this->post($lembar, ['mapel'=>$mid+1] + $nilai)->assertForbidden();
        $this->post($lembar, ['sas'=>[999=>[1=>90]]] + $nilai)->assertStatus(422);
        $this->post($lembar, $nilai)->assertRedirect($lembar);
        $this->assertEquals(70, AkunDb::sambung($this->wali,'tinjau')->table('mapel')->where('id', $mid)->value('kktp'));

        $this->masuk($this->wali, 2);
        $this->get('/leger')->assertOk()->assertSee('87')->assertSee('Siswa Contoh');
        $this->get('/rapor/'.$sid)->assertOk()->assertSee('BTA')->assertSee('87')->assertSee('Sekolah Bersama');

        $this->masuk($this->operator);
        $versi = $this->get($url)->viewData('versi');
        $this->post('/operator/tugas', ['guru'=>$this->guru,'versi'=>$versi])->assertRedirect($url);
        $this->masuk($this->guru);
        $this->get($lembar)->assertForbidden();
        $this->post($lembar, $nilai)->assertForbidden();
        $this->masuk($this->wali, 2);
        $this->get('/leger')->assertOk()->assertSee('87');
    }

    public function test_rombel_disimpan_terpisah_dan_koreksi_tidak_menghapus_data(): void
    {
        $this->masuk($this->operator);
        $data = ['wali'=>$this->wali, 'kelas'=>1, 'aksi'=>'simpan_rombel'];
        $tujuan = '/operator/tugas?wali='.$this->wali.'&guru='.$this->wali.'&tingkat=1#mapel';
        $this->post('/operator/mapel', $data)->assertSessionHasErrors('paralel');
        $this->post('/operator/mapel', $data+['paralel'=>'a'])->assertRedirect($tujuan)->assertSessionHas('status');
        $this->assertSame('A', AkunDb::sambung($this->wali,'tinjau')->table('kelas')->where('tingkat',1)->value('rombel'));
        $this->get('/operator')->assertOk()->assertSee('Wali Kelas 1A');
        $this->get('/operator/tugas?wali='.$this->wali.'&guru='.$this->wali)->assertOk()->assertSee('Wali Kelas 1A');
        $db = AkunDb::sambung($this->wali,'tinjau');
        $mid = $db->table('mapel')->where('kelas',1)->value('id');
        $sid = $db->table('siswa')->insertGetId(['nama'=>'Siswa Uji','sekolah_id'=>1,'kelas'=>1]);
        $db->table('sas')->insert(['siswa_id'=>$sid,'mapel_id'=>$mid,'slot'=>1,'nilai'=>88]);
        AkunService::pusat()->table('tugas_mengajar')->insert(['guru_id'=>$this->guru,'wali_id'=>$this->wali,'kelas'=>1,'mapel_id'=>$mid]);
        $this->post('/operator/mapel', $data+['paralel'=>'B'])->assertRedirect($tujuan);
        $db = AkunDb::sambung($this->wali,'tinjau');
        $this->assertSame('B',$db->table('kelas')->where('tingkat',1)->value('rombel'));
        $this->assertEquals(88,$db->table('sas')->where('siswa_id',$sid)->value('nilai'));
        $this->assertEquals(1,AkunService::pusat()->table('tugas_mengajar')->where('wali_id',$this->wali)->count());
        $this->post('/operator/mapel', ['wali'=>$this->guruLain,'kelas'=>1,'paralel'=>'B','aksi'=>'simpan_rombel'])->assertSessionHasErrors('paralel');
        $this->post('/operator/mapel', ['wali'=>$this->guruLain,'kelas'=>1,'paralel'=>'A','aksi'=>'simpan_rombel'])->assertRedirect();
        $this->get('/operator')->assertOk()->assertSee('Wali Kelas 1A')->assertSee('Wali Kelas 1B');
        $this->masuk($this->guru);
        $this->post('/operator/mapel', $data+['paralel'=>'C'])->assertForbidden();
    }

    public function test_wali_merangkap_dan_bentrok_ditolak(): void
    {
        $this->masuk($this->operator);
        $this->post('/operator/mapel',['wali'=>$this->wali,'kelas'=>2,'paralel'=>'B'])->assertRedirect();
        $mid = AkunDb::sambung($this->wali,'tinjau')->table('mapel')->where('nama','Matematika')->value('id');
        $key = $this->wali.'/2/'.$mid;
        foreach ([$this->guruLain,$this->guru] as $g) {
            $url = '/operator/tugas?guru='.$g;
            $versi = $this->get($url)->assertOk()->viewData('versi');
            $response = $this->post('/operator/tugas',['guru'=>$g,'versi'=>$versi,'pilih'=>[$key]]);
            if ($g === $this->guruLain) $response->assertRedirect($url);
            else $response->assertSessionHasErrors('pilih');
        }
        $this->assertEquals(1,AkunService::pusat()->table('tugas_mengajar')->count());
        $this->masuk($this->guruLain);
        $this->get('/')->assertOk()->assertSee('Kelas mengajar saya')->assertSee('2B');
        $this->masuk($this->guru);
        $this->get('/')->assertOk()->assertSee('Belum ada tugas mengajar');
    }

    public function test_berkas_semester_terpisah_dan_bisa_dibuka_kembali(): void
    {
        $db = AkunDb::sambung($this->wali,'tinjau');
        $db->table('siswa')->insert(['nama'=>'Mira','sekolah_id'=>1,'kelas'=>1,'izin'=>3]);
        $db->table('sas')->insert(['siswa_id'=>1,'mapel_id'=>1,'slot'=>1,'nilai'=>90]);
        $this->masuk($this->operator);
        $data = ['nama'=>'Sekolah Uji','tahun'=>'2026/2027','kab_jenis'=>'Kabupaten'];
        $this->post('/profil',$data+['semester'=>2])->assertRedirect('/profil');
        $baru = AkunDb::sambung($this->wali,'tinjau');
        $this->assertSame(0,$baru->table('sas')->count());
        $this->assertEquals(0,$baru->table('siswa')->value('izin'));
        $this->post('/profil',$data+['semester'=>1])->assertRedirect('/profil');
        $lama = AkunDb::sambung($this->wali,'tinjau');
        $this->assertEquals(90,$lama->table('sas')->value('nilai'));
        $this->assertEquals(3,$lama->table('siswa')->value('izin'));
    }

    public function test_impor_siswa_diperiksa_sebelum_disimpan_dan_duplikat_dilewati(): void
    {
        $this->masuk($this->wali,2);
        $rows = array_fill(0,7,[]);
        $rows[] = ['No.','NIS','NISN','Nama','Panggilan','Tempat / Tanggal Lahir','Jenis Kelamin','Agama'];
        $rows[] = [1,'001','0123456789','Siswa Uji','Uji','Kota, 01/02/2018','P','Islam'];
        $rows[] = [2,'001','0123456789','Duplikat','','','P','Islam'];
        $rows[] = [3,'002','0198765432','Tanpa JK','','','','Islam'];
        $path = \App\Support\Xlsx::tulis($rows, 'IDENTITAS SISWA');
        $berkas = new \Illuminate\Http\UploadedFile($path,'uji.xlsx',null,null,true);
        $cek = $this->post('/siswa/impor',['berkas'=>$berkas])->assertOk();
        $this->assertCount(1,$cek->viewData('siap'));
        $this->assertCount(2,$cek->viewData('galat'));
        $this->assertEquals(0,DB::connection('akun')->table('siswa')->count());
        $token = $cek->viewData('token');
        $this->post('/siswa/impor/simpan',compact('token'))->assertRedirect('/siswa');
        $this->post('/siswa/impor/simpan',compact('token'))->assertRedirect('/siswa');
        $q = DB::connection('akun')->table('siswa');
        $this->assertSame(1,$q->count());
        $this->assertSame('0123456789',$q->value('nisn'));
        $this->assertSame('2018-02-01',$q->value('tgl_lahir'));
        @unlink($path);
    }

    public function test_menu_rapor_kelas_dan_akses_guru_mapel(): void
    {
        $this->masuk($this->wali,1);
        AkunDb::pakai($this->wali);
        \App\Http\Controllers\GerbangController::siapkanKelas(1,1);
        DB::table('siswa')->insert(['nama'=>'Siswa Demo','sekolah_id'=>1,'kelas'=>1,'jk'=>'P','agama'=>'Islam']);
        $this->get('/')->assertOk()->assertSee('Rapor intrakurikuler')->assertSee('Menu akun');
        foreach (['siswa','mapel','nilai','nilai/materi','catatan?lembar=ekskul','catatan?lembar=saran',
            'catatan?lembar=absensi','leger','leger?jenis=seni','leger?jenis=agama','grafik','rapor/semua',
            'rapor','sertifikat','buku-induk','buku-induk/cetak','projek?p=1','projek/nilai?p=1&catatan=1',
            'rapor-projek?p=dua','rapor-projek?p=semua'] as $url) {
            $this->get('/'.$url)->assertOk();
        }
        $this->masuk($this->guru);
        $this->post('/siswa/impor',[])->assertForbidden();
        $this->post('/siswa/impor/simpan',[])->assertForbidden();
    }

    public function test_rapor_per_semester_status_siswa_dan_sampul(): void
    {
        $this->masuk($this->wali,1);
        AkunDb::pakai($this->wali);
        \App\Http\Controllers\GerbangController::siapkanKelas(1,1);
        $mid = DB::table('mapel')->where('kelas',1)->value('id');
        $sid = DB::table('siswa')->insertGetId(['nama'=>'Mira Arsip','nis'=>'001','nisn'=>'0123456789','sekolah_id'=>1,'kelas'=>1]);
        DB::table('sas')->insert(['siswa_id'=>$sid,'mapel_id'=>$mid,'slot'=>1,'nilai'=>91]);
        $this->get('/rapor/'.$sid)->assertOk()->assertSee('xl-sampul',false)->assertSee('001');
        $this->post('/siswa/'.$sid.'/hapus')->assertRedirect('/siswa');
        $this->assertSame('nonaktif',DB::connection('akun')->table('siswa')->where('id',$sid)->value('status_siswa'));
        $this->assertEquals(91,DB::connection('akun')->table('sas')->where('siswa_id',$sid)->value('nilai'));
        $this->get('/nilai')->assertOk()->assertDontSee('Mira Arsip');
        $this->get('/rapor')->assertOk()->assertSee('Mira Arsip');
        $this->get('/rapor-tts')->assertNotFound();
        $this->post('/siswa/'.$sid,['status_siswa'=>'aktif'])->assertRedirect('/siswa');
        $this->masuk($this->operator);
        $this->post('/profil',['nama'=>'Sekolah Uji','tahun'=>'2026/2027','semester'=>2,'kab_jenis'=>'Kabupaten'])->assertRedirect('/profil');
        $this->masuk($this->wali,1);
        $this->get('/rapor/'.$sid)->assertOk()->assertDontSee('class="rapor kertas xl xl-sampul"',false);
        $q = http_build_query(['periode'=>'2026/2027 · Ganjil']);
        $this->get('/leger?'.$q)->assertOk()->assertSee('Mira Arsip')->assertSee('91');
        $this->get('/rapor/'.$sid.'?'.$q)->assertOk()->assertSee('class="rapor kertas xl xl-sampul"',false);
        $this->get('/leger?periode=invalid')->assertNotFound();
    }
}
