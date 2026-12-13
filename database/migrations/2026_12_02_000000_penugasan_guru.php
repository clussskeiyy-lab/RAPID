<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $schema = Schema::connection('pusat');
        $schema->table('sekolah_pusat', function (Blueprint $table) {
            $table->text('profil_bersama')->nullable();
        });
        $schema->create('tugas_mengajar', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('guru_id');
            $table->unsignedBigInteger('wali_id');
            $table->unsignedBigInteger('mapel_id');
            $table->unsignedTinyInteger('kelas');
            $table->unique(['guru_id', 'wali_id', 'kelas', 'mapel_id']);
            $table->index(['wali_id', 'kelas']);
        });
    }
    public function down(): void
    {
        $schema = Schema::connection('pusat');
        $schema->dropIfExists('tugas_mengajar');
        $schema->table('sekolah_pusat', fn (Blueprint $table) => $table->dropColumn('profil_bersama'));
    }
};
