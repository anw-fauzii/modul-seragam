<?php

namespace App\Models\Admin\DataMaster;

use App\Models\Admin\Seragam\Pesanan;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nis',
    'akademik_master_kelas_id',
    'akademik_master_sekolah_id',
    'nama_lengkap',
    'status',
])]
#[Table('akademik_master_siswa')]
class Siswa extends Model
{
    protected $primaryKey = 'nis';

    public $incrementing = false;

    protected $keyType = 'string';

    public const string STATUS_AKTIF = 'Aktif';

    /**
     * Relasi minimal siswa yang dimuat untuk kebutuhan modul seragam.
     *
     * @var list<string>
     */
    public const array SERAGAM_RELATIONS = [
        'kelas:id,nama_kelas,jenjang_kelas',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'akademik_master_kelas_id' => 'integer',
            'akademik_master_sekolah_id' => 'integer',
        ];
    }

    /**
     * Filter hanya siswa berstatus Aktif.
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->whereIn($query->qualifyColumn('status'), [self::STATUS_AKTIF, 'aktif', 'AKTIF']);
    }

    /**
     * Relasi ke akun User SSO berdasarkan NIS / nomor induk.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nis', 'no_induk');
    }

    /**
     * Relasi ke Kelas saat ini.
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'akademik_master_kelas_id');
    }

    /**
     * Relasi ke transaksi pesanan seragam siswa.
     *
     * @return HasMany<Pesanan, $this>
     */
    public function seragamPesanans(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'siswa_nis', 'nis');
    }
}

