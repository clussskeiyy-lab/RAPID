<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keamanan: riwayat perubahan (log_audit) dan penanda wajib ganti kata sandi.
 * Akun yang sudah ada diminta mengganti kata sandi satu kali agar sandi lama yang lemah tidak terus dipakai.
 */
return new class extends Migration
{
    public function up(): void
    {
        $skema = Schema::connection('pusat');
        if (!$skema->hasTable('log_audit')) {
            $skema->create('log_audit', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('akun_id')->nullable();
                $t->string('nama')->nullable();
                $t->string('peran')->nullable();
                $t->unsignedBigInteger('sekolah_pusat_id')->nullable()->index();
                $t->string('aksi');
                $t->text('rincian')->nullable();
                $t->string('ip', 45)->nullable();
                $t->timestamp('created_at')->nullable()->index();
            });
        }
        if (!$skema->hasColumn('akun', 'wajib_ganti')) {
            $skema->table('akun', fn (Blueprint $t) => $t->unsignedTinyInteger('wajib_ganti')->default(0));
            DB::connection('pusat')->table('akun')->whereNotNull('password')->update(['wajib_ganti' => 1]);
        }
    }

    public function down(): void
    {
        $skema = Schema::connection('pusat');
        $skema->dropIfExists('log_audit');
        if ($skema->hasColumn('akun', 'wajib_ganti')) $skema->table('akun', fn (Blueprint $t) => $t->dropColumn('wajib_ganti'));
    }
};
