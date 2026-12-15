<?php

namespace App\Models\Admin\Seragam;

use App\Models\User;
use App\Traits\HasSqid;
use Database\Factories\Admin\Seragam\StokBarangFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('seragam_stok_barang')]
#[Fillable(['barang_ukuran_id', 'stok', 'jenis', 'keterangan', 'user_id', 'opname_id'])]
class StokBarang extends Model
{
    /** @use HasFactory<StokBarangFactory> */
    use HasFactory, HasSqid;

    public const string JENIS_RESTOCK = 'restock';

    public const string JENIS_MUTASI = 'mutasi';

    public const string JENIS_OPNAME = 'opname';

    public const string JENIS_KOREKSI = 'koreksi';

    /** @var array<string, string> */
    public const array JENIS_LABELS = [
        self::JENIS_RESTOCK => 'Restock Supplier',
        self::JENIS_MUTASI => 'Mutasi Manual',
        self::JENIS_KOREKSI => 'Koreksi / Rusak',
        self::JENIS_OPNAME => 'Stock Opname',
    ];

    /** @var list<string> */
    public const array MANUAL_JENIS = [
        self::JENIS_RESTOCK,
        self::JENIS_MUTASI,
        self::JENIS_KOREKSI,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'user_id' => 'integer',
        ];
    }

    public function jenisLabel(): string
    {
        return self::JENIS_LABELS[$this->jenis ?? self::JENIS_MUTASI] ?? 'Mutasi Manual';
    }

    public function jenisBadgeColor(): string
    {
        return match ($this->jenis ?? self::JENIS_MUTASI) {
            self::JENIS_RESTOCK => 'success',
            self::JENIS_OPNAME => 'info',
            self::JENIS_KOREKSI => 'warning',
            default => 'secondary',
        };
    }

    /**
     * @return BelongsTo<BarangUkuran, $this>
     */
    public function barangUkuran(): BelongsTo
    {
        return $this->belongsTo(BarangUkuran::class, 'barang_ukuran_id', 'id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * @return BelongsTo<StockOpname, $this>
     */
    public function opname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'opname_id', 'id');
    }
}
