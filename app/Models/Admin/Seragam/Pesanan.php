<?php

namespace App\Models\Admin\Seragam;

use App\Models\Admin\Seragam\Concerns\HasStringPrimaryKey;
use App\Models\User;
use Database\Factories\Admin\Seragam\PesananFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('seragam_pesanan')]
#[Fillable(['id', 'nama_siswa', 'nama_pemesan', 'kelas', 'total_harga', 'user_id', 'status'])]
class Pesanan extends Model
{
    /** @use HasFactory<PesananFactory> */
    use HasFactory, HasStringPrimaryKey;

    /** @var array<int, string> */
    public const STATUSES = ['Selesai', 'Pending', 'Gagal', 'Retur'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_harga' => 'integer',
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
     * @return HasMany<PesananDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(PesananDetail::class, 'pesanan_id', 'id');
    }

    /**
     * @return HasMany<Retur, $this>
     */
    public function returs(): HasMany
    {
        return $this->hasMany(Retur::class, 'pesanan_id', 'id');
    }
}
