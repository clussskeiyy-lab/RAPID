<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyamakan struktur database lama dengan kebutuhan kode Rapor Glass.
     * Aman dijalankan setelah migration login_dan_kelas: setiap kolom/tabel
     * diperiksa lebih dahulu sehingga tidak dibuat dua kali.
     */
    public function up(): void
    {
        if (Schema::hasTable('akun')) {
            $missing = [];
            foreach (['username', 'password', 'sekolah_id'] as $column) {
                if (!Schema::hasColumn('akun', $column)) {
                    $missing[] = $column;
                }
            }

            if ($missing) {
                Schema::table('akun', function (Blueprint $table) use ($missing) {
                    foreach ($missing as $column) {
                        if ($column === 'username') {
                            $table->string('username')->nullable()->unique();
                        } elseif ($column === 'password') {
                            $table->string('password')->nullable();
                        } elseif ($column === 'sekolah_id') {
                            $table->unsignedBigInteger('sekolah_id')->nullable();
                        }
                    }
                });
            }
        }

        foreach (['siswa', 'mapel'] as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'kelas')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedTinyInteger('kelas')->default(4);
                });
            }
        }

        if (!Schema::hasTable('kelas')) {
            Schema::create('kelas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('sekolah_id');
                $table->unsignedTinyInteger('tingkat');
                $table->string('rombel')->nullable();
                $table->string('guru')->nullable();
                $table->string('nip_guru')->nullable();
                $table->unique(['sekolah_id', 'tingkat']);
            });
        } else {
            $missing = [];
            foreach (['sekolah_id', 'tingkat', 'rombel', 'guru', 'nip_guru'] as $column) {
                if (!Schema::hasColumn('kelas', $column)) {
                    $missing[] = $column;
                }
            }

            if ($missing) {
                Schema::table('kelas', function (Blueprint $table) use ($missing) {
                    foreach ($missing as $column) {
                        if ($column === 'sekolah_id') {
                            $table->unsignedBigInteger('sekolah_id')->nullable();
                        } elseif ($column === 'tingkat') {
                            $table->unsignedTinyInteger('tingkat')->nullable();
                        } else {
                            $table->string($column)->nullable();
                        }
                    }
                });
            }
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom/tabel pada rollback agar data akun
        // dan pengaturan kelas yang mungkin sudah terisi tetap aman.
    }
};
