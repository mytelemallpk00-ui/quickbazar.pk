<?php

namespace App\Models;

use App\Support\SlugNormalizer;
use Illuminate\Database\Eloquent\Model;

class SlugRedirect extends Model
{
    protected $fillable = [
        'kind',
        'old_slug',
        'new_slug',
    ];

    public static function remember(string $kind, string $oldSlug, string $newSlug): void
    {
        $oldSlug = SlugNormalizer::decode($oldSlug);
        $newSlug = SlugNormalizer::clean($newSlug);
        if ($oldSlug === '' || $newSlug === '' || $oldSlug === $newSlug) {
            return;
        }

        static::query()
            ->where('kind', $kind)
            ->where('new_slug', $oldSlug)
            ->update(['new_slug' => $newSlug]);

        static::query()->updateOrCreate(
            ['kind' => $kind, 'old_slug' => $oldSlug],
            ['new_slug' => $newSlug],
        );

        $encoded = rawurlencode($oldSlug);
        if ($encoded !== $oldSlug && $encoded !== $newSlug) {
            static::query()->updateOrCreate(
                ['kind' => $kind, 'old_slug' => $encoded],
                ['new_slug' => $newSlug],
            );
        }
    }

    public static function target(string $kind, string $incoming): ?string
    {
        $decoded = SlugNormalizer::decode($incoming);
        $candidates = array_values(array_unique(array_filter([
            $incoming,
            $decoded,
            rawurlencode($decoded),
        ])));

        $target = static::query()
            ->where('kind', $kind)
            ->whereIn('old_slug', $candidates)
            ->value('new_slug');

        if (is_string($target) && $target !== '') {
            return $target;
        }

        $clean = SlugNormalizer::clean($decoded);
        if ($clean === '' || $clean === $decoded) {
            return null;
        }

        $model = match ($kind) {
            'product' => Product::class,
            'category' => Category::class,
            'blog' => BlogPost::class,
            default => null,
        };

        if ($model && $model::query()->where('slug', $clean)->exists()) {
            return $clean;
        }

        return null;
    }
}
