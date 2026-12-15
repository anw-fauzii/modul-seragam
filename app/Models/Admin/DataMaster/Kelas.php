<?php

namespace App\Models\Admin\DataMaster;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'akademik_master_tahun_ajaran_id',
    'akademik_master_sekolah_id',
    'karyawan_nipy',
    'pendamping_nipy',
    'tingkatan_kelas',
    'nama_kelas',
    'jenjang_kelas',
    'romawi',
])]
#[Table('akademik_master_kelas')]
class Kelas extends Model
{
    /**
     * Urutan standar jenjang pendidikan untuk pengurutan tampilan & statistik.
     *
     * @var list<string>
     */
    public const array JENJANG_ORDER = ['PG', 'PAUD', 'TK', 'SD', 'SMP', 'SMA', 'SMK'];

    /**
     * Membandingkan dua kode jenjang sesuai urutan tingkat pendidikan sekolah.
     */
    public static function compareJenjangOrder(string $a, string $b): int
    {
        $normA = strtoupper(trim($a));
        $normB = strtoupper(trim($b));

        $posA = array_search($normA, self::JENJANG_ORDER, true);
        $posB = array_search($normB, self::JENJANG_ORDER, true);

        if ($posA !== false && $posB !== false) {
            return $posA <=> $posB;
        }
        if ($posA !== false) {
            return -1;
        }
        if ($posB !== false) {
            return 1;
        }

        return $normA <=> $normB;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'akademik_master_tahun_ajaran_id' => 'integer',
            'akademik_master_sekolah_id' => 'integer',
        ];
    }

    /**
     * @return HasMany<Siswa, $this>
     */
    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class, 'akademik_master_kelas_id');
    }
}

