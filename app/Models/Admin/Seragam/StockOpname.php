<?php

namespace App\Models\Admin\Seragam;

use App\Models\Admin\Seragam\Concerns\HasStringPrimaryKey;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('seragam_stock_opname')]
#[Fillable([
    'id',
    'tanggal_opname',
    'unit',
    'catatan',
    'total_sku',
    'total_selisih_plus',
    'total_selisih_minus',
    'user_id',
])]
class StockOpname extends Model
{
    use HasStringPrimaryKey;

    /** @var list<string> */
    public const array UNITS = ['Semua', 'PG', 'TK', 'SD'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_opname' => 'date',
            'total_sku' => 'integer',
            'total_selisih_plus' => 'integer',
            'total_selisih_minus' => 'integer',
            'user_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * @return HasMany<StockOpnameDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(StockOpnameDetail::class, 'stock_opname_id', 'id');
    }

    /**
     * @return HasMany<StokBarang, $this>
     */
    public function stokBarangs(): HasMany
    {
        return $this->hasMany(StokBarang::class, 'opname_id', 'id');
    }
}

