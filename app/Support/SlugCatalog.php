<?php

namespace App\Support;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Product;
use App\Models\ProgrammaticSeoLanding;
use App\Models\SlugRedirect;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SlugCatalog
{
    public function rewriteExisting(): void
    {
        if (! Schema::hasTable('slug_redirects')) {
            return;
        }

        $this->rewriteModel(Product::class, 'product', 'name');
        $this->rewriteModel(Category::class, 'category', 'name');
        $this->rewriteModel(BlogPost::class, 'blog', 'title');
        $this->rewriteModel(CmsPage::class, 'cms', 'title');

        if (Schema::hasTable('programmatic_seo_landings')) {
            $this->rewriteModel(ProgrammaticSeoLanding::class, 'pseo', 'headline');
        }

        $this->rewriteStoredCopies();
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function rewriteModel(string $modelClass, string $kind, string $labelColumn): void
    {
        $table = (new $modelClass)->getTable();
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'slug')) {
            return;
        }

        $columns = ['id', 'slug'];
        if (Schema::hasColumn($table, $labelColumn)) {
            $columns[] = $labelColumn;
        }

        $plans = [];
        $taken = [];

        foreach ($modelClass::query()->orderBy('id')->get($columns) as $row) {
            $label = in_array($labelColumn, $columns, true) ? (string) ($row->{$labelColumn} ?? '') : '';
            $base = SlugNormalizer::clean((string) ($row->slug ?: $label));
            if ($base === '') {
                $base = $kind;
            }

            $slug = $base;
            $suffix = 2;
            while (isset($taken[$slug])) {
                $slug = SlugNormalizer::clean($base.'-'.$suffix) ?: ($base.'-'.$suffix);
                $suffix++;
            }
            $taken[$slug] = true;
            $plans[] = [$row, $slug];
        }

        foreach ($plans as [$row, $slug]) {
            $old = (string) $row->slug;
            if ($old === $slug) {
                continue;
            }

            SlugRedirect::remember($kind, $old, $slug);
            $modelClass::query()->whereKey($row->id)->update(['slug' => $slug]);
        }
    }

    public function rewriteStoredCopies(): void
    {
        $redirects = SlugRedirect::query()->orderByRaw('LENGTH(old_slug) DESC')->get();
        if ($redirects->isEmpty()) {
            return;
        }

        $this->replaceInRows('site_settings', ['value']);
        $this->replaceInRows('cms_pages', ['content_html', 'hero_subtitle', 'hero_buttons', 'sections']);
        $this->replaceInRows('blog_posts', ['content', 'snippet']);
        $this->replaceInRows('categories', ['description']);
        $this->replaceInRows('products', ['description', 'short_description', 'detail_body']);
    }

    /** @param  list<string>  $columns */
    protected function replaceInRows(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $columns = array_values(array_filter(
            $columns,
            fn (string $column): bool => Schema::hasColumn($table, $column),
        ));
        if ($columns === [] || ! Schema::hasColumn($table, 'id')) {
            return;
        }

        $redirects = SlugRedirect::query()->orderByRaw('LENGTH(old_slug) DESC')->get();

        foreach (DB::table($table)->select(array_merge(['id'], $columns))->orderBy('id')->cursor() as $row) {
            $updates = [];
            foreach ($columns as $column) {
                $value = $row->{$column} ?? null;
                if (! is_string($value) || $value === '') {
                    continue;
                }
                $next = $this->replaceText($value, $redirects);
                if ($next !== $value) {
                    $updates[$column] = $next;
                }
            }
            if ($updates !== []) {
                DB::table($table)->where('id', $row->id)->update($updates);
            }
        }
    }

    protected function replaceText(string $value, mixed $redirects): string
    {
        foreach ($redirects as $redirect) {
            $old = (string) $redirect->old_slug;
            $new = (string) $redirect->new_slug;
            if ($old === '' || $new === '' || $old === $new) {
                continue;
            }

            $prefix = match ($redirect->kind) {
                'product' => '/products/',
                'blog' => '/blog/',
                'category' => 'cat=',
                default => null,
            };
            if ($prefix === null) {
                continue;
            }

            $value = str_replace($prefix.$old, $prefix.$new, $value);
            $encoded = rawurlencode($old);
            if ($encoded !== $old) {
                $value = str_replace($prefix.$encoded, $prefix.$new, $value);
            }
        }

        return $value;
    }
}
