<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::connection('pusat')->table('akun')
            ->where('peran', 'Guru Kelas')
            ->update(['peran' => 'Wali Kelas']);
    }

    public function down(): void
    {
        // Peran asal tidak dapat dibedakan setelah penggabungan.
    }
};
