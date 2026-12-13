<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Akun sekarang punya username + kata sandi, dan terikat ke satu sekolah.
        Schema::table('akun', function (Blueprint $t) {
            $t->string('username')->nullable()->unique();
            $t->string('password')->nullable();
            $t->unsignedBigInteger('sekolah_id')->nullable();
        });

        // Data siswa dan mata pelajaran dipisah per tingkat kelas (1-6 SD).
        // Data lama otomatis masuk ke kelas 4.
        Schema::table('siswa', fn (Blueprint $t) => $t->unsignedTinyInteger('kelas')->default(4));
        Schema::table('mapel', fn (Blueprint $t) => $t->unsignedTinyInteger('kelas')->default(4));

        // Data khas kelas: rombel (A/B/C), guru kelas, dan NIP-nya.
        Schema::create('kelas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sekolah_id');
            $t->unsignedTinyInteger('tingkat');
            $t->string('rombel')->nullable();
            $t->string('guru')->nullable();
            $t->string('nip_guru')->nullable();
            $t->unique(['sekolah_id', 'tingkat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
        Schema::table('mapel', fn (Blueprint $t) => $t->dropColumn('kelas'));
        Schema::table('siswa', fn (Blueprint $t) => $t->dropColumn('kelas'));
        Schema::table('akun', function (Blueprint $t) {
            $t->dropUnique(['username']);
            $t->dropColumn(['username', 'password', 'sekolah_id']);
        });
    }
};
