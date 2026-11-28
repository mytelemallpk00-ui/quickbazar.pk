<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SlugNormalizer
{
    public static function decode(string $value): string
    {
        $value = trim(str_replace('+', ' ', $value));
        $guard = 0;

        while ($guard < 3 && str_contains($value, '%')) {
            $decoded = rawurldecode($value);
            if ($decoded === $value) {
                break;
            }
            $value = trim($decoded);
            $guard++;
        }

        return $value;
    }

    public static function clean(?string $value): string
    {
        $value = self::decode((string) $value);
        if ($value === '') {
            return '';
        }

        $slug = Str::slug($value);
        $slug = trim($slug, '-');

        return Str::limit($slug, 180, '');
    }

    public static function unique(string $base, string $modelClass, mixed $ignoreId = null): string
    {
        $base = $base !== '' ? $base : 'item';
        $slug = $base;
        $suffix = 2;

        while (self::taken($modelClass, $slug, $ignoreId)) {
            $slug = Str::limit($base.'-'.$suffix, 180, '');
            $suffix++;
            if ($suffix > 500) {
                break;
            }
        }

        return $slug;
    }

    protected static function taken(string $modelClass, string $slug, mixed $ignoreId): bool
    {
        /** @var class-string<Model> $modelClass */
        $query = $modelClass::query()->where('slug', $slug);
        if ($ignoreId) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}
