<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('p5_projek')) Schema::create('p5_projek', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sekolah_id');
            $t->unsignedInteger('kelas');
            $t->unsignedInteger('no');
            $t->string('nama')->nullable();
            $t->text('deskripsi')->nullable();
            $t->text('sub_json')->nullable();   // daftar kunci sub-elemen "d.e.s" (maksimal 9)
            $t->unique(['sekolah_id', 'kelas', 'no']);
        });
        if (!Schema::hasTable('p5_nilai')) Schema::create('p5_nilai', function (Blueprint $t) {
            $t->unsignedBigInteger('projek_id');
            $t->unsignedBigInteger('siswa_id');
            $t->string('kunci');                // dim:<d> atau sub:<d.e.s>
            $t->string('level', 4);             // BB | MB | BSH | SB
            $t->primary(['projek_id', 'siswa_id', 'kunci']);
        });
        if (!Schema::hasTable('p5_catatan')) Schema::create('p5_catatan', function (Blueprint $t) {
            $t->unsignedBigInteger('projek_id');
            $t->unsignedBigInteger('siswa_id');
            $t->text('catatan')->nullable();
            $t->primary(['projek_id', 'siswa_id']);
        });
        if (!Schema::hasColumn('siswa', 'induk_json')) Schema::table('siswa', fn (Blueprint $t) => $t->text('induk_json')->nullable());
    }

    public function down(): void {}
};
