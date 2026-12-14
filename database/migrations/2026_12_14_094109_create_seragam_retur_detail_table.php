<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('seragam_retur_detail', function (Blueprint $table) {
            $table->id();
            $table->string('retur_id');
            $table->foreignId('pesanan_detail_id')->constrained('seragam_pesanan_detail');
            $table->integer('kuantitas');
            $table->string('barang_ukuran_id')->nullable();
            $table->timestamps();

            $table->foreign('retur_id')
                ->references('id')
                ->on('seragam_retur');
            $table->foreign('barang_ukuran_id')
                ->references('id')
                ->on('seragam_barang_ukuran');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seragam_retur_detail');
    }
};
