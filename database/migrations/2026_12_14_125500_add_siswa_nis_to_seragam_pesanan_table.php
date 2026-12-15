<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan referensi siswa_nis agar pesanan terintegrasi ke akademik_master_siswa
     * tanpa duplikasi data master siswa baru, sambil menjaga fallback data historis.
     */
    public function up(): void
    {
        Schema::table('seragam_pesanan', function (Blueprint $table) {
            $table->string('siswa_nis')->nullable()->after('id')->index();
            $table->string('nama_siswa')->nullable()->change();
            $table->string('kelas')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seragam_pesanan', function (Blueprint $table) {
            $table->dropIndex(['siswa_nis']);
            $table->dropColumn('siswa_nis');
            $table->string('nama_siswa')->nullable(false)->change();
            $table->string('kelas')->nullable(false)->change();
        });
    }
};

