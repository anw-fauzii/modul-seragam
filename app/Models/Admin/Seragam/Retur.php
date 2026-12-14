<?php

namespace App\Models\Admin\Seragam;

use App\Models\Admin\Seragam\Concerns\HasStringPrimaryKey;
use Database\Factories\Admin\Seragam\ReturFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('seragam_retur')]
#[Fillable(['id', 'pesanan_id'])]
class Retur extends Model
{
    /** @use HasFactory<ReturFactory> */
    use HasFactory, HasStringPrimaryKey;

    /**
     * @return BelongsTo<Pesanan, $this>
     */
    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id', 'id');
    }

    /**
     * @return HasMany<ReturDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(ReturDetail::class, 'retur_id', 'id');
    }
}
