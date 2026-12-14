<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\CatalogProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function topSelling(Request $request)
    {
        $limit = min(20, max(1, (int) $request->get('limit', 8)));

        $productIds = DB::table('order_items')
            ->select('product_id', DB::raw('SUM(quantity) as sold_qty'))
            ->whereNotNull('product_id')
            ->groupBy('product_id')
            ->orderByDesc('sold_qty')
            ->limit($limit)
            ->pluck('sold_qty', 'product_id');

        if ($productIds->isEmpty()) {
            return response()->json(['data' => []]);
        }

        $products = Product::with([
            'category:id,name,slug',
            'sizeOptions:id,name,slug',
            'colorOptions:id,name,slug',
            'brands:id,name,slug',
            'genders:id,name,slug',
            'styles:id,name,slug',
            'images',
        ])
            ->whereIn('id', $productIds->keys())
            ->where('is_active', true)
            ->get()
            ->sortByDesc(fn (Product $p) => (int) ($productIds[$p->id] ?? 0))
            ->values();

        $data = $products->map(function (Product $product) use ($productIds) {
            $row = CatalogProduct::present($product);
            $row['sold_qty'] = (int) ($productIds[$product->id] ?? 0);

            return $row;
        });

        return response()->json(['data' => $data]);
    }

    public function index(Request $request)
    {
        $perPage = min(50, max(1, (int) $request->get('per_page', 12)));

        $brand = trim((string) $request->get('brand', ''));
        $sort = trim((string) $request->get('sort', 'name'));

        $products = Product::with([
                'category:id,name,slug',
                'sizeOptions:id,name,slug',
                'colorOptions:id,name,slug',
                'brands:id,name,slug',
                'genders:id,name,slug',
                'styles:id,name,slug',
                'images',
            ])
            ->where('is_active', true)
            ->when($request->category, function ($q) use ($request) {
                $slug = $request->category;
                $q->where(function ($w) use ($slug) {
                    $w->whereHas('category', fn ($c) => $c->where('slug', $slug))
                        ->orWhereHas('categories', fn ($c) => $c->where('slug', $slug));
                });
            })
            ->when($request->gender, function ($q) use ($request) {
                $slug = trim((string) $request->gender);
                $q->where(function ($w) use ($slug) {
                    $w->where('gender', $slug)
                        ->orWhereRaw("LOWER(REPLACE(COALESCE(gender, ''), ' ', '-')) = ?", [strtolower($slug)])
                        ->orWhereHas('genders', function ($g) use ($slug) {
                            $g->where('slug', $slug)
                                ->orWhereRaw("LOWER(REPLACE(name, ' ', '-')) = ?", [strtolower($slug)]);
                        });
                });
            })
            ->when($request->style, function ($q) use ($request) {
                $slug = trim((string) $request->style);
                $q->where(function ($w) use ($slug) {
                    $w->where('style', $slug)
                        ->orWhereRaw("LOWER(REPLACE(COALESCE(style, ''), ' ', '-')) = ?", [strtolower($slug)])
                        ->orWhereHas('styles', function ($s) use ($slug) {
                            $s->where('slug', $slug)
                                ->orWhereRaw("LOWER(REPLACE(name, ' ', '-')) = ?", [strtolower($slug)]);
                        });
                });
            })
            ->when($request->color, function ($q) use ($request) {
                $slug = trim((string) $request->color);
                $q->whereHas('colorOptions', function ($c) use ($slug) {
                    $c->where('slug', $slug)
                        ->orWhereRaw("LOWER(REPLACE(name, ' ', '-')) = ?", [strtolower($slug)]);
                });
            })
            ->when($request->size, function ($q) use ($request) {
                $slug = trim((string) $request->size);
                $q->whereHas('sizeOptions', function ($s) use ($slug) {
                    $s->where('slug', $slug)
                        ->orWhereRaw("LOWER(REPLACE(name, ' ', '-')) = ?", [strtolower($slug)]);
                });
            })
            ->when($brand !== '', function ($q) use ($brand) {
                $slug = strtolower(trim($brand));
                $needle = strtolower(str_replace('-', ' ', $slug));
                $matched = \App\Models\Brand::query()
                    ->where(function ($b) use ($slug, $needle) {
                        $b->where('slug', $slug)
                            ->orWhereRaw("LOWER(REPLACE(REPLACE(name, '_', '-'), ' ', '-')) = ?", [$slug])
                            ->orWhereRaw('LOWER(name) = ?', [$needle]);
                    })
                    ->first();
                $brandIds = $matched ? $matched->filterIds() : [];

                $q->where(function ($w) use ($slug, $needle, $brandIds) {
                    if ($brandIds) {
                        $w->whereHas('brands', fn ($b) => $b->whereIn('brands.id', $brandIds));
                    }
                    $w->orWhereHas('brands', function ($b) use ($slug, $needle) {
                        $b->where('slug', $slug)
                            ->orWhereRaw("LOWER(REPLACE(REPLACE(name, '_', '-'), ' ', '-')) = ?", [$slug])
                            ->orWhereRaw('LOWER(name) LIKE ?', ['%'.$needle.'%']);
                    })
                        // Match legacy products that only store brand text (no pivot row).
                        ->orWhereRaw("LOWER(REPLACE(REPLACE(COALESCE(brand, ''), '_', '-'), ' ', '-')) = ?", [$slug])
                        ->orWhereRaw('LOWER(COALESCE(brand, \'\')) LIKE ?', ['%'.$needle.'%'])
                        ->orWhereRaw(
                            "LOWER(REPLACE(REPLACE(COALESCE(brand, ''), '_', '-'), ' ', '-')) LIKE ?",
                            ['%'.$slug.'%']
                        );
                });
            })
            ->when($request->featured, fn ($q) => $q->where('is_featured', true))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('name', 'like', $term)
                        ->orWhere('model_article', 'like', $term)
                        ->orWhere('sku', 'like', $term);
                });
            })
            ->when($sort === 'price_asc', fn ($q) => $q->orderByRaw('COALESCE(sale_price, price) asc'))
            ->when($sort === 'price_desc', fn ($q) => $q->orderByRaw('COALESCE(sale_price, price) desc'))
            ->when($sort === 'latest', fn ($q) => $q->latest())
            ->when(! in_array($sort, ['price_asc', 'price_desc', 'latest'], true), fn ($q) => $q->orderBy('model_article')->orderBy('name'))
            ->paginate($perPage);

        return response()->json([
            'data' => $products->getCollection()->map(fn (Product $product) => CatalogProduct::present($product))->values(),
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
            'total' => $products->total(),
            'per_page' => $products->perPage(),
        ]);
    }

    public function show(string $slug)
    {
        $product = Product::with(['category:id,name,slug', 'sizeOptions', 'colorOptions', 'brands', 'images'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return response()->json(['data' => CatalogProduct::present($product)]);
    }

    public function lookup(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return response()->json(['message' => 'Product code is required.'], 422);
        }

        if (filter_var($code, FILTER_VALIDATE_URL)) {
            $parts = parse_url($code);
            $query = [];
            parse_str($parts['query'] ?? '', $query);
            if (! empty($query['sku'])) {
                $code = (string) $query['sku'];
            } elseif (! empty($parts['path']) && preg_match('#/products/([^/]+)#', $parts['path'], $m)) {
                $code = urldecode($m[1]);
            }
        }

        $product = Product::with(['category:id,name,slug', 'sizeOptions', 'colorOptions', 'brands', 'images'])
            ->where('is_active', true)
            ->where(function ($q) use ($code) {
                $q->where('sku', $code)
                    ->orWhere('slug', $code)
                    ->orWhere('model_article', $code)
                    ->orWhere('name', $code);
                if (ctype_digit($code)) {
                    $q->orWhere('id', (int) $code);
                }
            })
            ->first();

        // Fallback QR format: articleName-Colors-MRP 123 (also older bracketed form)
        if (! $product && str_contains($code, 'MRP')) {
            $candidates = Product::with(['category:id,name,slug', 'sizeOptions', 'colorOptions', 'brands', 'images'])
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('sku')->orWhere('sku', '');
                })
                ->latest('id')
                ->limit(300)
                ->get();
            $product = $candidates->first(fn (Product $row) => $row->qrCodeValue() === $code);
        }

        if (! $product) {
            return response()->json(['message' => 'Product not found for this code.'], 404);
        }

        return response()->json(['data' => CatalogProduct::present($product)]);
    }
}
