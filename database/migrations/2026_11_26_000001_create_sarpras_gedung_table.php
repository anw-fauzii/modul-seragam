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
        Schema::create('sarpras_gedung', function (Blueprint $table) {
            $table->id();
            $table->string('kode_gedung', 30);
            $table->string('nama_gedung', 150);
            $table->string('lokasi', 255)->nullable();
            $table->unsignedSmallInteger('jumlah_lantai')->default(1);
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('kode_gedung');
            $table->index('nama_gedung');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sarpras_gedung');
    }
};

