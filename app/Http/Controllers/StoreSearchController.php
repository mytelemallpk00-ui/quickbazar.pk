<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\SiteSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim(preg_replace('/\s+/u', ' ', (string) $request->query('q', '')) ?? '');
        $term = mb_substr($term, 0, 80);
        if (mb_strlen($term) < 2) {
            return response()->json(['products' => []]);
        }

        $like = '%'.addcslashes($term, '%_\\').'%';
        $category = trim((string) $request->query('cat', ''));

        $products = Product::query()
            ->with('productCategory')
            ->where(function ($query) use ($like): void {
                $query->where('name', 'like', $like)
                    ->orWhere('short_description', 'like', $like)
                    ->orWhere('category', 'like', $like);
            })
            ->when($category !== '' && $category !== 'all', function ($query) use ($category): void {
                $query->where(function ($inner) use ($category): void {
                    $inner->whereHas('productCategory', fn ($categories) => $categories->where('slug', $category))
                        ->orWhere('category', $category);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(function (Product $product): array {
                return [
                    'name' => $product->name,
                    'category' => $product->productCategory?->name ?? $product->category,
                    'price' => 'Rs. '.number_format((float) $product->price, 0),
                    'image' => SiteSettings::mediaUrl((string) ($product->image ?? ''), '/images/quick-bazar-logo.png'),
                    'url' => route('product.show', $product),
                ];
            })
            ->values();

        return response()->json(['products' => $products]);
    }
}
