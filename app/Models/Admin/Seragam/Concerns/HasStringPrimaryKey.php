<?php

namespace App\Models\Admin\Seragam\Concerns;

trait HasStringPrimaryKey
{
    public function initializeHasStringPrimaryKey(): void
    {
        $this->incrementing = false;
        $this->keyType = 'string';
    }

    public function getIncrementing(): bool
    {
        return false;
    }

    public function getKeyType(): string
    {
        return 'string';
    }
}

