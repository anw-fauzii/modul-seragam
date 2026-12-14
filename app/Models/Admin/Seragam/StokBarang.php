<?php

namespace App\Models\Admin\Seragam;

use App\Traits\HasSqid;
use Database\Factories\Admin\Seragam\StokBarangFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('seragam_stok_barang')]
#[Fillable(['barang_ukuran_id', 'stok'])]
class StokBarang extends Model
{
    /** @use HasFactory<StokBarangFactory> */
    use HasFactory, HasSqid;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<BarangUkuran, $this>
     */
    public function barangUkuran(): BelongsTo
    {
        return $this->belongsTo(BarangUkuran::class, 'barang_ukuran_id', 'id');
    }
}
