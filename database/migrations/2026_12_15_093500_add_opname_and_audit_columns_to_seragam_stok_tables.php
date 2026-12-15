<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan tabel berita acara Stock Opname serta kolom audit pada seragam_stok_barang.
     */
    public function up(): void
    {
        Schema::create('seragam_stock_opname', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->date('tanggal_opname');
            $table->enum('unit', ['Semua', 'PG', 'TK', 'SD'])->default('Semua');
            $table->string('catatan')->nullable();
            $table->integer('total_sku')->default(0);
            $table->integer('total_selisih_plus')->default(0);
            $table->integer('total_selisih_minus')->default(0);
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });

        Schema::create('seragam_stock_opname_detail', function (Blueprint $table) {
            $table->id();
            $table->string('stock_opname_id');
            $table->string('barang_ukuran_id');
            $table->integer('stok_sistem');
            $table->integer('stok_fisik');
            $table->integer('selisih');
            $table->string('catatan')->nullable();
            $table->timestamps();

            $table->foreign('stock_opname_id')
                ->references('id')
                ->on('seragam_stock_opname')
                ->cascadeOnDelete();

            $table->foreign('barang_ukuran_id')
                ->references('id')
                ->on('seragam_barang_ukuran');
        });

        Schema::table('seragam_stok_barang', function (Blueprint $table) {
            $table->string('jenis', 30)->default('mutasi')->after('stok')->index();
            $table->string('keterangan')->nullable()->after('jenis');
            $table->foreignId('user_id')->nullable()->after('keterangan')->constrained('users')->nullOnDelete();
            $table->string('opname_id')->nullable()->after('user_id')->index();

            $table->foreign('opname_id')
                ->references('id')
                ->on('seragam_stock_opname')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seragam_stok_barang', function (Blueprint $table) {
            $table->dropForeign(['opname_id']);
            $table->dropForeign(['user_id']);
            $table->dropIndex(['opname_id']);
            $table->dropIndex(['jenis']);
            $table->dropColumn(['jenis', 'keterangan', 'user_id', 'opname_id']);
        });

        Schema::dropIfExists('seragam_stock_opname_detail');
        Schema::dropIfExists('seragam_stock_opname');
    }
};

