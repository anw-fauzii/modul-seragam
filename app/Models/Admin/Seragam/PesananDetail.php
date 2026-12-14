<?php

namespace App\Models\Admin\Seragam;

use Database\Factories\Admin\Seragam\PesananDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('seragam_pesanan_detail')]
#[Fillable(['pesanan_id', 'barang_ukuran_id', 'kuantitas', 'harga', 'diskon', 'subtotal'])]
class PesananDetail extends Model
{
    /** @use HasFactory<PesananDetailFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kuantitas' => 'integer',
            'harga' => 'integer',
            'diskon' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Pesanan, $this>
     */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id', 'id');
    }

    /**
     * @return BelongsTo<BarangUkuran, $this>
     */
    public function barangUkuran(): BelongsTo
    {
        return $this->belongsTo(BarangUkuran::class, 'barang_ukuran_id', 'id');
    }

    /**
     * @return HasMany<ReturDetail, $this>
     */
    public function returDetails(): HasMany
    {
        return $this->hasMany(ReturDetail::class, 'pesanan_detail_id', 'id');
    }
}
