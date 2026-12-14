<?php

namespace App\Models\Admin\Seragam;

use App\Models\Admin\Seragam\Concerns\HasStringPrimaryKey;
use Database\Factories\Admin\Seragam\BarangFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('seragam_barang')]
#[Fillable(['id', 'kategori_id', 'supplier_id', 'nama_barang', 'unit', 'foto'])]
class Barang extends Model
{
    /** @use HasFactory<BarangFactory> */
    use HasFactory, HasStringPrimaryKey;

    /** @var array<int, string> */
    public const UNITS = ['PG', 'TK', 'SD'];

    /**
     * @return BelongsTo<Kategori, $this>
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id', 'id');
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'id');
    }

    /**
     * @return HasMany<BarangUkuran, $this>
     */
    public function ukurans(): HasMany
    {
        return $this->hasMany(BarangUkuran::class, 'barang_id', 'id');
    }
}
