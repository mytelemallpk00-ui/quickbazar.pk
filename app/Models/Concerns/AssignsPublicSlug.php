<?php

namespace App\Models\Concerns;

use App\Exceptions\SlugMoved;
use App\Models\SlugRedirect;
use App\Support\SlugNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait AssignsPublicSlug
{
    public static function bootAssignsPublicSlug(): void
    {
        static::saving(function (Model $model): void {
            /** @var Model&self $model */
            $kind = $model->publicSlugKind();
            $label = '';
            foreach (['name', 'title', 'headline'] as $column) {
                if (filled($model->getAttribute($column))) {
                    $label = (string) $model->getAttribute($column);
                    break;
                }
            }

            $clean = SlugNormalizer::clean(filled($model->getAttribute('slug')) ? (string) $model->getAttribute('slug') : $label);
            if ($clean === '') {
                $clean = $kind;
            }
            $clean = SlugNormalizer::unique($clean, $model::class, $model->getKey());

            $original = $model->getOriginal('slug');
            if (is_string($original) && $original !== '' && $original !== $clean && Schema::hasTable('slug_redirects')) {
                SlugRedirect::remember($kind, $original, $clean);
            }

            $model->setAttribute('slug', $clean);
        });
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $field ??= $this->getRouteKeyName();
        $found = $this->where($field, $value)->first();
        if ($found) {
            return $found;
        }

        $decoded = SlugNormalizer::decode((string) $value);
        if ($decoded !== (string) $value) {
            $found = $this->where($field, $decoded)->first();
            if ($found) {
                return $found;
            }
        }

        if (Schema::hasTable('slug_redirects')) {
            $target = SlugRedirect::target($this->publicSlugKind(), (string) $value);
            if (is_string($target) && $target !== '') {
                throw new SlugMoved($this->publicSlugKind(), $target);
            }
        }

        return null;
    }

    abstract public function publicSlugKind(): string;
}
