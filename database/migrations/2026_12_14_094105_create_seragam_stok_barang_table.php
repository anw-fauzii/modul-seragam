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
        Schema::create('seragam_stok_barang', function (Blueprint $table) {
            $table->id();
            $table->string('barang_ukuran_id');
            $table->integer('stok');
            $table->timestamps();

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
        Schema::dropIfExists('seragam_stok_barang');
    }
};
