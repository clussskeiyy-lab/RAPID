<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Hak akses kini dibedakan per peran. Akun nooraysyah memegang rapor kelas IIA (mencetak rapor, catatan, buku induk),
 * jadi dijadikan Wali Kelas agar fitur tersebut tetap tersedia. Operator sekolah dapat mengubah perannya kapan saja.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::connection('pusat')->table('akun')->where('username', 'nooraysyah')->where('peran', 'Guru Kelas')->update(['peran' => 'Wali Kelas']);
    }

    public function down(): void {}
};
