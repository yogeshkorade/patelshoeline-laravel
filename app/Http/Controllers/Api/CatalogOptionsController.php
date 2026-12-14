<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Gender;
use App\Models\Product;
use App\Models\Size;
use App\Models\Style;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CatalogOptionsController extends Controller
{
    public function index(Request $request)
    {
        $brandKey = trim((string) $request->query('brand', $request->query('brand_slug', '')));
        $brandId = (int) $request->query('brand_id', 0);

        // Plain arrays only — cached Collections can unserialize as incomplete classes (styles broke).
        $payload = Cache::remember('api.catalog.options.v3', 120, function () {
            $brandModels = Brand::query()
                ->where('is_active', true)
                ->with(['parent:id,name,slug,logo_path', 'children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name')])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            $brands = $brandModels->map(fn (Brand $brand) => $this->brandRow($brand))->values();

            $categories = $this->rows(Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']));
            $genders = $this->rows(Gender::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']));
            $styles = $this->rows(Style::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']));
            $colors = $this->rows(Color::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']));
            $sizes = $this->rows(Size::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']));

            $needsFallback = $brands->isEmpty() || $categories->isEmpty() || $genders->isEmpty()
                || $styles->isEmpty() || $colors->isEmpty() || $sizes->isEmpty();

            if ($needsFallback) {
                $products = Product::with(['brands:id,name', 'categories:id,name', 'genders:id,name', 'styles:id,name', 'colorOptions:id,name', 'sizeOptions:id,name'])
                    ->where('is_active', true)
                    ->latest('id')
                    ->take(60)
                    ->get(['id', 'brand', 'gender', 'style', 'category_id']);

                if ($brands->isEmpty()) {
                    $brands = $this->uniqueFrom(
                        $products->flatMap(fn ($p) => $p->brands->pluck('name')->push($p->brand))->filter()
                    );
                }
                if ($categories->isEmpty()) {
                    $categories = $this->uniqueFrom(
                        $products->flatMap(fn ($p) => $p->categories->pluck('name')->push($p->category?->name))->filter()
                    );
                }
                if ($genders->isEmpty()) {
                    $genders = $this->uniqueFrom(
                        $products->flatMap(fn ($p) => $p->genders->pluck('name')->push($p->gender))->filter()
                    );
                }
                if ($styles->isEmpty()) {
                    $styles = $this->uniqueFrom(
                        $products->flatMap(fn ($p) => $p->styles->pluck('name')->push($p->style))->filter()
                    );
                }
                if ($colors->isEmpty()) {
                    $colors = $this->uniqueFrom(
                        $products->flatMap(fn ($p) => $p->colorOptions->pluck('name'))->filter()
                    );
                }
                if ($sizes->isEmpty()) {
                    $sizes = $this->uniqueFrom(
                        $products->flatMap(fn ($p) => $p->sizeOptions->pluck('name'))->filter()
                    );
                }
            }

            if ($genders->isEmpty()) {
                $genders = $this->uniqueFrom(['Men', 'Women', 'Boys', 'Girls', 'Kids', 'Infants', 'Unisex']);
            }
            if ($styles->isEmpty()) {
                $styles = $this->uniqueFrom(['Sports', 'Formal', 'Casual', 'Ethnic', 'Safety', 'Outdoor', 'Comfort', 'Sandals', 'Slippers']);
            }
            if ($colors->isEmpty()) {
                $colors = $this->uniqueFrom(['Black', 'Brown', 'Tan', 'White', 'Navy', 'Grey', 'Red', 'Olive']);
            }
            if ($sizes->isEmpty()) {
                $sizes = $this->uniqueFrom(['5', '6', '7', '8', '9', '10', '11', '12', '13', 'UK 3', 'UK 4', 'UK 5']);
            }

            return [
                'brands' => $brands->values()->all(),
                'categories' => $categories->values()->all(),
                'genders' => $genders->values()->all(),
                'styles' => $styles->values()->all(),
                'colors' => $colors->values()->all(),
                'sizes' => $sizes->values()->all(),
            ];
        });

        // Guard against any leftover non-array values from older cache entries.
        foreach (['brands', 'categories', 'genders', 'styles', 'colors', 'sizes'] as $key) {
            if (! is_array($payload[$key] ?? null)) {
                $payload[$key] = collect($payload[$key] ?? [])->values()->all();
            }
        }

        // When a brand is selected, only return categories used by that brand's products.
        if ($brandKey !== '' || $brandId > 0) {
            $payload['categories'] = $this->categoriesForBrand($brandKey, $brandId);
        }

        return response()->json(['data' => $payload]);
    }

    private function categoriesForBrand(string $brandSlug, int $brandId = 0): array
    {
        $brand = null;
        if ($brandId > 0) {
            $brand = Brand::with('children:id,parent_id')->find($brandId);
        } elseif ($brandSlug !== '') {
            $brand = Brand::with('children:id,parent_id')->where('slug', $brandSlug)->first();
        }
        if (! $brand) {
            return [];
        }

        $brandIds = $brand->filterIds();

        $categories = Category::query()
            ->where('is_active', true)
            ->where(function ($q) use ($brandIds) {
                $q->whereIn('id', function ($sub) use ($brandIds) {
                    $sub->from('product_category')
                        ->select('category_id')
                        ->whereIn('product_id', function ($p) use ($brandIds) {
                            $p->from('products')
                                ->select('products.id')
                                ->where('products.is_active', true)
                                ->join('product_brand', 'product_brand.product_id', '=', 'products.id')
                                ->whereIn('product_brand.brand_id', $brandIds);
                        });
                })->orWhereIn('id', function ($sub) use ($brandIds) {
                    $sub->from('products')
                        ->select('category_id')
                        ->whereNotNull('category_id')
                        ->where('is_active', true)
                        ->whereIn('id', function ($p) use ($brandIds) {
                            $p->from('product_brand')->select('product_id')->whereIn('brand_id', $brandIds);
                        });
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return $this->rows($categories)->values()->all();
    }

    private function brandRow(Brand $brand): array
    {
        $logo = MediaUrl::to($brand->logo_path ?: $brand->parent?->logo_path);
        $children = $brand->relationLoaded('children')
            ? $brand->children->map(fn (Brand $child) => [
                'id' => $child->id,
                'name' => $child->name,
                'slug' => $child->slug,
                'logo' => MediaUrl::to($child->logo_path ?: $brand->logo_path),
                'parent_id' => $brand->id,
                'parent_name' => $brand->name,
                'main_name' => $brand->name,
                'sub_name' => $child->name,
            ])->values()->all()
            : [];

        return [
            'id' => $brand->id,
            'name' => $brand->name,
            'slug' => $brand->slug ?: Str::slug($brand->name),
            'logo' => $logo,
            'parent_id' => $brand->parent_id,
            'parent_name' => $brand->parent?->name,
            'main_name' => $brand->mainName(),
            'sub_name' => $brand->subName(),
            'children' => $children,
        ];
    }

    private function rows($items)
    {
        return collect($items)->map(function ($row) {
            $name = is_array($row) ? ($row['name'] ?? '') : ($row->name ?? '');
            $slug = is_array($row) ? ($row['slug'] ?? '') : ($row->slug ?? '');
            $id = is_array($row) ? ($row['id'] ?? null) : ($row->id ?? null);
            $slug = $slug ?: Str::slug((string) $name);

            return [
                'id' => $id ?: $slug,
                'name' => $name,
                'slug' => $slug,
            ];
        })->filter(fn ($row) => filled($row['name']) && filled($row['slug']))->values();
    }

    private function uniqueFrom($names)
    {
        return collect($names)
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique(fn ($name) => Str::slug($name))
            ->values()
            ->map(fn ($name) => [
                'id' => Str::slug($name),
                'name' => $name,
                'slug' => Str::slug($name),
            ]);
    }
}
