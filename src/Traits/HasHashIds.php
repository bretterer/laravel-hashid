<?php

declare(strict_types=1);

namespace Bretterer\LaravelHashId\Traits;

use Bretterer\LaravelHashId\LaravelHashId;
use Illuminate\Database\Eloquent\Concerns\HasUniqueStringIds;

trait HasHashIds
{
    use HasUniqueStringIds;

    public function idPrefix(): string
    {
        return '';
    }

    public function hashIdLength(): int
    {
        return LaravelHashId::DEFAULT_LENGTH;
    }

    /**
     * Generate a new unique key for the model.
     */
    public function newUniqueId(): string
    {
        $hashId = (new LaravelHashId)->generate($this->hashIdLength());

        return empty($this->idPrefix()) ? $hashId : $this->idPrefix().LaravelHashId::PREFIX_SEPARATOR.$hashId;
    }

    /**
     * Determine if given key is valid.
     */
    protected function isValidUniqueId(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $value = collect(explode(LaravelHashId::PREFIX_SEPARATOR, $value))->last();

        $length = $this->hashIdLength();

        return is_string($value)
            && mb_strlen($value) === $length
            && preg_match('/^[0-9A-Za-z]{'.$length.'}$/', $value) === 1;
    }
}
