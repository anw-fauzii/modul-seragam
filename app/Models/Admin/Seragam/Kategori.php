<?php

namespace App\Models\Admin\Seragam;

use App\Models\Admin\Seragam\Concerns\HasStringPrimaryKey;
use Database\Factories\Admin\Seragam\KategoriFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('seragam_kategori')]
#[Fillable(['id', 'nama_kategori'])]
class Kategori extends Model
{
    /** @use HasFactory<KategoriFactory> */
    use HasFactory, HasStringPrimaryKey;

    /**
     * @return HasMany<Barang, $this>
     */
    public function barangs(): HasMany
    {
        return $this->hasMany(Barang::class, 'kategori_id', 'id');
    }
}
