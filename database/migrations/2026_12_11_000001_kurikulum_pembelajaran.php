<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  $s=Schema::connection('pusat');
  if (!$s->hasTable('kurikulum_versi')) $s->create('kurikulum_versi',function(Blueprint $t){
   $t->id(); $t->unsignedBigInteger('sekolah_id'); $t->string('periode'); $t->string('nama'); $t->string('sumber',500); $t->string('status'); $t->unsignedBigInteger('aktor'); $t->timestamp('waktu'); $t->unsignedBigInteger('pemeriksa')->nullable(); $t->timestamp('diperiksa')->nullable(); $t->index(['sekolah_id','periode','status']);
  });
  if (!$s->hasTable('kurikulum_cp')) $s->create('kurikulum_cp',function(Blueprint $t){
   $t->id(); $t->unsignedBigInteger('kurikulum_id'); $t->string('fase',1); $t->string('mapel'); $t->string('kunci_mapel'); $t->string('agama',100)->default(''); $t->text('isi'); $t->string('sumber',500); $t->string('status'); $t->unsignedBigInteger('aktor'); $t->timestamp('waktu'); $t->unsignedBigInteger('pemeriksa')->nullable(); $t->timestamp('diperiksa')->nullable(); $t->index(['kurikulum_id','fase','kunci_mapel','agama','status'],'cp_cari');
  });
  if (!$s->hasTable('rencana_pembelajaran')) $s->create('rencana_pembelajaran',function(Blueprint $t){
   $t->id(); $t->unsignedBigInteger('sekolah_id'); $t->unsignedBigInteger('wali_id'); $t->integer('kelas'); $t->unsignedBigInteger('mapel_id'); $t->string('periode'); $t->string('agama',100)->default(''); $t->text('analisis')->nullable(); $t->text('atp')->nullable(); $t->unsignedBigInteger('cp_id')->nullable(); $t->unsignedBigInteger('aktor'); $t->timestamp('waktu'); $t->unique(['sekolah_id','wali_id','kelas','mapel_id','periode','agama'],'rencana_unik');
  });
 }
 public function down(): void { /* Jangan menghapus riwayat kurikulum dan perencanaan sekolah. */ }
};
