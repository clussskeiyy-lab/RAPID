<?php
use App\Services\AkunService;
use App\Support\AkunDb;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Operator sekolah: akun dikelompokkan per sekolah (sekolah_pusat) agar operator hanya mengelola akun di sekolahnya. */
return new class extends Migration
{
    public function up(): void
    {
        $pusat = DB::connection('pusat');
        $s = Schema::connection('pusat');
        if (!$s->hasTable('sekolah_pusat')) $s->create('sekolah_pusat', function (Blueprint $t) {
            $t->id(); $t->string('nama'); $t->string('kunci')->unique(); $t->timestamp('created_at')->nullable();
        });
        if (!$s->hasColumn('akun', 'sekolah_pusat_id')) $s->table('akun', fn (Blueprint $t) => $t->unsignedBigInteger('sekolah_pusat_id')->nullable());
        if (!$s->hasColumn('akun', 'aktif')) $s->table('akun', fn (Blueprint $t) => $t->integer('aktif')->default(1));

        // Kelompokkan akun lama menurut nama sekolah di database masing-masing.
        foreach ($pusat->table('akun')->whereNull('sekolah_pusat_id')->orderBy('id')->get() as $a) {
            if (!AkunDb::ada((int)$a->id)) continue;
            $nama = AkunDb::sambung((int)$a->id, 'tinjau')->table('sekolah')->orderBy('id')->value('nama');
            if (!$nama) continue;
            $pusat->table('akun')->where('id', $a->id)->update(['sekolah_pusat_id' => AkunService::sekolahPusat($nama)]);
        }
    }

    public function down(): void {}
};
