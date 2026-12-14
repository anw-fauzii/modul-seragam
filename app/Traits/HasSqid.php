<?php

namespace App\Traits;

use App\Support\SqidCodec;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

trait HasSqid
{
    public function getRouteKey(): mixed
    {
        $key = $this->getKey();

        if ($key === null) {
            return null;
        }

        return static::encodeSqid((int) $key);
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function sqid(): Attribute
    {
        return Attribute::get(function (): ?string {
            $key = $this->getKey();

            return $key === null ? null : static::encodeSqid((int) $key);
        });
    }

    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        $id = $this->decodeSqidOrFail($value);

        return $this->resolveRouteBindingQuery($this, $id, $this->getKeyName())->firstOrFail();
    }

    public function resolveSoftDeletableRouteBinding($value, $field = null): ?Model
    {
        if ($field !== null) {
            return parent::resolveSoftDeletableRouteBinding($value, $field);
        }

        $id = $this->decodeSqidOrFail($value);

        return $this->resolveRouteBindingQuery($this, $id, $this->getKeyName())
            ->withTrashed()
            ->firstOrFail();
    }

    public static function encodeSqid(int $id): string
    {
        return SqidCodec::encode($id);
    }

    public static function decodeSqid(mixed $value): ?int
    {
        return SqidCodec::decode($value);
    }

    protected function decodeSqidOrFail(mixed $value): int
    {
        $id = static::decodeSqid($value);

        if ($id === null) {
            abort(404);
        }

        return $id;
    }
}

