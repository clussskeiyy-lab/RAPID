<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  $s=Schema::connection('pusat');
  if (!$s->hasTable('finalisasi_rapor')) $s->create('finalisasi_rapor',function(Blueprint $t){$t->unsignedBigInteger('wali_id');$t->integer('kelas');$t->string('periode');$t->string('status');$t->text('catatan')->nullable();$t->unsignedBigInteger('aktor');$t->timestamp('waktu');$t->primary(['wali_id','kelas','periode']);});
  if (!$s->hasTable('penyerahan_mapel')) $s->create('penyerahan_mapel',function(Blueprint $t){$t->unsignedBigInteger('tugas_id');$t->string('periode');$t->timestamp('waktu');$t->unsignedBigInteger('aktor');$t->primary(['tugas_id','periode']);});
  if (!$s->hasTable('riwayat_nilai')) $s->create('riwayat_nilai',function(Blueprint $t){$t->id();$t->unsignedBigInteger('sekolah_id');$t->unsignedBigInteger('aktor');$t->unsignedBigInteger('wali_id');$t->integer('kelas');$t->string('periode');$t->text('perubahan');$t->timestamp('waktu');});
 }
 public function down(): void { /* Riwayat tidak dihapus melalui rollback. */ }
};
