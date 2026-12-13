<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sekolah', function (Blueprint $t) {
            $t->id();
            foreach (['nama', 'npsn', 'alamat', 'kepsek', 'nip_kepsek', 'guru', 'nip_guru', 'kelas', 'tahun'] as $k)
                $t->string($k)->nullable();
            $t->integer('semester')->default(1);
        });
        Schema::create('siswa', function (Blueprint $t) {
            $t->id();
            foreach (['nis', 'nisn', 'nama', 'jk', 'agama', 'ekskul', 'naik'] as $k) $t->string($k)->nullable();
            $t->text('ekskul_desk')->nullable();
            $t->text('catatan')->nullable();
            $t->integer('sakit')->default(0);
            $t->integer('izin')->default(0);
            $t->integer('alpa')->default(0);
        });
        Schema::create('mapel', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->integer('kktp')->default(70);
        });
        Schema::create('tp', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('mapel_id');
            $t->string('jenis', 1);
            $t->string('nama');
        });
        Schema::create('nilai', function (Blueprint $t) {
            $t->unsignedBigInteger('siswa_id');
            $t->unsignedBigInteger('tp_id');
            $t->float('nilai')->nullable();
            $t->unique(['siswa_id', 'tp_id']);
        });
        Schema::create('sas', function (Blueprint $t) {
            $t->unsignedBigInteger('siswa_id');
            $t->unsignedBigInteger('mapel_id');
            $t->float('nilai')->nullable();
            $t->unique(['siswa_id', 'mapel_id']);
        });
    }

    public function down(): void
    {
        foreach (['sas', 'nilai', 'tp', 'mapel', 'siswa', 'sekolah'] as $t) Schema::dropIfExists($t);
    }
};
