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
        Schema::create('seragam_barang', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('kategori_id');
            $table->string('supplier_id');
            $table->string('nama_barang');
            $table->enum('unit', ['PG', 'TK', 'SD']);
            $table->text('foto')->nullable();
            $table->timestamps();

            $table->foreign('kategori_id')
                ->references('id')
                ->on('seragam_kategori');
            $table->foreign('supplier_id')
                ->references('id')
                ->on('seragam_supplier');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seragam_barang');
    }
};
