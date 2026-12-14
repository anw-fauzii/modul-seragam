<?php

namespace App\Models\Admin\Seragam;

use App\Models\Admin\Seragam\Concerns\HasStringPrimaryKey;
use Database\Factories\Admin\Seragam\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('seragam_supplier')]
#[Fillable(['id', 'nama_supplier', 'penanggung_jawab', 'telepon', 'alamat'])]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory, HasStringPrimaryKey;

    /**
     * @return HasMany<Barang, $this>
     */
    public function barangs(): HasMany
    {
        return $this->hasMany(Barang::class, 'supplier_id', 'id');
    }
}
