<?php

namespace App\Models\Admin\Seragam;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('seragam_stock_opname_detail')]
#[Fillable([
    'stock_opname_id',
    'barang_ukuran_id',
    'stok_sistem',
    'stok_fisik',
    'selisih',
    'catatan',
])]
class StockOpnameDetail extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok_sistem' => 'integer',
            'stok_fisik' => 'integer',
            'selisih' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<StockOpname, $this>
     */
    public function stockOpname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'stock_opname_id', 'id');
    }

    /**
     * @return BelongsTo<BarangUkuran, $this>
     */
    public function barangUkuran(): BelongsTo
    {
        return $this->belongsTo(BarangUkuran::class, 'barang_ukuran_id', 'id');
    }
}

