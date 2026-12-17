<?php

namespace App\Models\Admin\Seragam;

use App\Models\Admin\DataMaster\Siswa;
use App\Models\Admin\Seragam\Concerns\HasStringPrimaryKey;
use App\Models\User;
use Carbon\Carbon;
use Database\Factories\Admin\Seragam\PesananFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('seragam_pesanan')]
#[Fillable(['id', 'siswa_nis', 'nama_siswa', 'nama_pemesan', 'kelas', 'total_harga', 'user_id', 'status'])]
class Pesanan extends Model
{
    /** @use HasFactory<PesananFactory> */
    use HasFactory, HasStringPrimaryKey;

    /** @var array<int, string> */
    public const STATUSES = ['Selesai', 'Pending', 'Gagal', 'Retur'];

    /**
     * Relasi minimal siswa & kelas untuk mencegah query N+1.
     *
     * @var list<string>
     */
    public const array SISWA_EAGER_RELATIONS = [
        'siswa:nis,akademik_master_kelas_id,nama_lengkap',
        'siswa.kelas:id,nama_kelas,jenjang_kelas',
    ];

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
     * Mengambil nama siswa dari master akademik_master_siswa bila ter-load,
     * atau fallback ke kolom historis nama_siswa untuk data impor lama.
     */
    protected function namaSiswa(): Attribute
    {
        return Attribute::get(function (mixed $value): string {
            $siswa = $this->relationLoaded('siswa') ? $this->getRelation('siswa') : null;
            $masterNama = $siswa?->getAttribute('nama_lengkap');

            if (is_string($masterNama) && trim($masterNama) !== '') {
                return $masterNama;
            }

            return is_string($value) && trim($value) !== '' ? $value : '-';
        });
    }

    /**
     * Mengambil nama kelas dari master akademik_master_kelas bila ter-load,
     * atau fallback ke kolom historis kelas untuk data impor lama.
     */
    protected function kelas(): Attribute
    {
        return Attribute::get(function (mixed $value): string {
            $siswa = $this->relationLoaded('siswa') ? $this->getRelation('siswa') : null;
            $kelas = ($siswa instanceof Siswa && $siswa->relationLoaded('kelas')) ? $siswa->getRelation('kelas') : null;
            $masterKelas = $kelas?->getAttribute('nama_kelas');

            if (is_string($masterKelas) && trim($masterKelas) !== '') {
                return $masterKelas;
            }

            return is_string($value) && trim($value) !== '' ? $value : '-';
        });
    }

    /**
     * Filter pencarian pesanan berdasarkan kode invoice, siswa master, kelas, atau kolom historis.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function filterSearch(Builder $query, string $search): Builder
    {
        $trimmed = trim($search);
        if ($trimmed === '') {
            return $query;
        }

        $keyword = "%{$trimmed}%";

        return $query->where(static function (Builder $nested) use ($query, $keyword): void {
            $nested->where($query->qualifyColumn('id'), 'like', $keyword)
                ->orWhere($query->qualifyColumn('siswa_nis'), 'like', $keyword)
                ->orWhere($query->qualifyColumn('nama_siswa'), 'like', $keyword)
                ->orWhere($query->qualifyColumn('nama_pemesan'), 'like', $keyword)
                ->orWhere($query->qualifyColumn('kelas'), 'like', $keyword)
                ->orWhereHas('siswa', static function (Builder $siswaQuery) use ($keyword): void {
                    $siswaQuery->where('nama_lengkap', 'like', $keyword)
                        ->orWhereHas('kelas', static fn (Builder $kelasQuery): Builder => $kelasQuery->where('nama_kelas', 'like', $keyword));
                });
        });
    }

    /**
     * Filter terpadu daftar pesanan (status, rentang tanggal, unit seragam, kelas, petugas, dan pencarian).
     *
     * @param  Builder<self>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<self>
     */
    #[Scope]
    protected function filterCriteria(Builder $query, array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $unit = trim((string) ($filters['unit'] ?? ''));
        $kelas = trim((string) ($filters['kelas'] ?? ''));
        $userId = (int) ($filters['user_id'] ?? 0);

        $dari = self::parseFilterDate($filters['dari'] ?? null);
        $sampai = self::parseFilterDate($filters['sampai'] ?? null);
        if ($dari !== null && $sampai !== null && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return $query
            ->filterSearch($search)
            ->when(in_array($status, self::STATUSES, true), fn (Builder $q): Builder => $q->where($query->qualifyColumn('status'), $status))
            ->when($dari !== null, fn (Builder $q): Builder => $q->whereDate($query->qualifyColumn('created_at'), '>=', $dari))
            ->when($sampai !== null, fn (Builder $q): Builder => $q->whereDate($query->qualifyColumn('created_at'), '<=', $sampai))
            ->when($userId > 0, fn (Builder $q): Builder => $q->where($query->qualifyColumn('user_id'), $userId))
            ->when(in_array($unit, Barang::UNITS, true), static function (Builder $q) use ($unit): void {
                $q->whereHas('details.barangUkuran.barang', static function (Builder $bq) use ($unit): void {
                    $bq->where('unit', $unit);
                });
            })
            ->when($kelas !== '', static function (Builder $q) use ($query, $kelas): void {
                $q->where(static function (Builder $nested) use ($query, $kelas): void {
                    $nested->where($query->qualifyColumn('kelas'), $kelas)
                        ->orWhereHas('siswa.kelas', static function (Builder $kq) use ($kelas): void {
                            $kq->where('nama_kelas', $kelas);
                        });
                });
            });
    }

    private static function parseFilterDate(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $trimmed)?->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return BelongsTo<Siswa, $this>
     */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_nis', 'nis');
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
