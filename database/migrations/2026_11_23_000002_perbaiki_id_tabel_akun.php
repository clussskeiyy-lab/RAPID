<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Database lama memiliki tabel akun tanpa kolom id.
     * Tambahkan id tanpa menghapus atau membuat ulang data akun.
     * Trigger menjaga agar akun baru otomatis memperoleh id yang sama
     * dengan SQLite rowid, sehingga insertGetId() dan query where('id', ...)
     * tetap bekerja seperti yang diharapkan aplikasi.
     */
    public function up(): void
    {
        if (!Schema::hasTable('akun')) {
            return;
        }

        if (DB::connection()->getDriverName() !== 'sqlite') {
            // Project ini dikonfigurasi menggunakan SQLite. Jangan mengubah
            // database lain secara diam-diam dengan strategi khusus SQLite.
            if (!Schema::hasColumn('akun', 'id')) {
                throw new RuntimeException('Migration perbaikan akun ini ditujukan untuk database SQLite.');
            }
            return;
        }

        if (!Schema::hasColumn('akun', 'id')) {
            DB::statement('ALTER TABLE "akun" ADD COLUMN "id" INTEGER');
        }

        // Isi id untuk akun lama dari rowid bawaan SQLite.
        DB::statement('UPDATE "akun" SET "id" = rowid WHERE "id" IS NULL');

        // Pastikan id unik. Jika ada data anomali, migration berhenti
        // daripada mengubah atau menghapus akun secara diam-diam.
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS "akun_id_unique" ON "akun" ("id")');

        // Akun yang dibuat setelah migration otomatis mendapat id.
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER IF NOT EXISTS "akun_set_id_after_insert"
            AFTER INSERT ON "akun"
            FOR EACH ROW
            WHEN NEW."id" IS NULL
            BEGIN
                UPDATE "akun" SET "id" = NEW.rowid WHERE rowid = NEW.rowid;
            END;
        SQL);
    }

    public function down(): void
    {
        // Sengaja tidak menghapus id atau trigger agar data akun tetap aman.
    }
};
