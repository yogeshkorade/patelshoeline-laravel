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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CatalogOptionsController extends Controller
{
    public function index()
    {
        $payload = Cache::remember('api.catalog.options', 120, function () {
            $brands = $this->rows(Brand::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']));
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
                'brands' => $brands->values(),
                'categories' => $categories->values(),
                'genders' => $genders->values(),
                'styles' => $styles->values(),
                'colors' => $colors->values(),
                'sizes' => $sizes->values(),
            ];
        });

        return response()->json(['data' => $payload]);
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
                'name' => Str::title(str_replace('-', ' ', Str::slug($name))) === Str::slug($name)
                    ? $name
                    : $name,
                'slug' => Str::slug($name),
            ]);
    }
}
