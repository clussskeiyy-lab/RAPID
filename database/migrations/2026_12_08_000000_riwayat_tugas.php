<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $s = Schema::connection('pusat');
        $s->table('akun', fn(Blueprint $t) => $t->string('nip',40)->nullable());
        $s->create('periode_akun', function(Blueprint $t) {
            $t->unsignedBigInteger('akun_id');
            $t->string('periode');
            $t->string('kode');
            $t->boolean('aktif');
            $t->primary(['akun_id','periode']);
        });
        $s->create('arsip_tugas', function(Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sekolah_id');
            $t->unsignedBigInteger('guru_id');
            $t->string('periode');
            $t->text('daftar');
            $t->timestamp('disimpan');
            $t->index(['sekolah_id','guru_id']);
        });
    }
    public function down(): void
    {
        $s = Schema::connection('pusat');
        $s->dropIfExists('periode_akun');
        $s->dropIfExists('arsip_tugas');
        $s->table('akun', fn(Blueprint $t) => $t->dropColumn('nip'));
    }
};
