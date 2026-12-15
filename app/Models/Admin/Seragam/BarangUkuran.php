<?php

namespace App\Models\Admin\Seragam;

use App\Models\Admin\Seragam\Concerns\HasStringPrimaryKey;
use Database\Factories\Admin\Seragam\BarangUkuranFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('seragam_barang_ukuran')]
#[Fillable(['id', 'barang_id', 'ukuran', 'harga_dasar', 'harga_jual', 'stok', 'diskon'])]
class BarangUkuran extends Model
{
    /** @use HasFactory<BarangUkuranFactory> */
    use HasFactory, HasStringPrimaryKey;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga_dasar' => 'integer',
            'harga_jual' => 'integer',
            'stok' => 'integer',
            'diskon' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Barang, $this>
     */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id', 'id');
    }

    /**
     * @return HasMany<StokBarang, $this>
     */
    public function stokBarangs(): HasMany
    {
        return $this->hasMany(StokBarang::class, 'barang_ukuran_id', 'id');
    }

    /**
     * @return HasMany<PesananDetail, $this>
     */
    public function pesananDetails(): HasMany
    {
        return $this->hasMany(PesananDetail::class, 'barang_ukuran_id', 'id');
    }

    /**
     * @return HasMany<ReturDetail, $this>
     */
    public function returDetails(): HasMany
    {
        return $this->hasMany(ReturDetail::class, 'barang_ukuran_id', 'id');
    }

    /**
     * @return HasMany<StockOpnameDetail, $this>
     */
    public function stockOpnameDetails(): HasMany
    {
        return $this->hasMany(StockOpnameDetail::class, 'barang_ukuran_id', 'id');
    }

    public function hargaSetelahDiskon(): int
    {
        return max(0, $this->harga_jual - ($this->diskon ?? 0));
    }
}
