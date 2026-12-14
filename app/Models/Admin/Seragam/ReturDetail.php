<?php

namespace App\Models\Admin\Seragam;

use Database\Factories\Admin\Seragam\ReturDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('seragam_retur_detail')]
#[Fillable(['retur_id', 'pesanan_detail_id', 'kuantitas', 'barang_ukuran_id'])]
class ReturDetail extends Model
{
    /** @use HasFactory<ReturDetailFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pesanan_detail_id' => 'integer',
            'kuantitas' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Retur, $this>
     */
    public function retur(): BelongsTo
    {
        return $this->belongsTo(Retur::class, 'retur_id', 'id');
    }

    /**
     * @return BelongsTo<PesananDetail, $this>
     */
    public function pesananDetail(): BelongsTo
    {
        return $this->belongsTo(PesananDetail::class, 'pesanan_detail_id', 'id');
    }

    /**
     * @return BelongsTo<BarangUkuran, $this>
     */
    public function barangUkuran(): BelongsTo
    {
        return $this->belongsTo(BarangUkuran::class, 'barang_ukuran_id', 'id');
    }
}
