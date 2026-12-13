<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('peran')->default('Guru Kelas');
            $t->timestamps();
        });
        // Data lama otomatis masuk ke sekolah id 1.
        Schema::table('siswa', fn (Blueprint $t) => $t->unsignedBigInteger('sekolah_id')->default(1));
        Schema::table('mapel', fn (Blueprint $t) => $t->unsignedBigInteger('sekolah_id')->default(1));
    }

    public function down(): void
    {
        Schema::table('siswa', fn (Blueprint $t) => $t->dropColumn('sekolah_id'));
        Schema::table('mapel', fn (Blueprint $t) => $t->dropColumn('sekolah_id'));
        Schema::dropIfExists('akun');
    }
};
