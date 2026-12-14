<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\Size;
use App\Services\ImageCompressService;
use App\Support\CatalogProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminProductController extends Controller
{
    public function __construct(private ImageCompressService $images) {}

    public function index(Request $request)
    {
        abort_unless($request->user()?->canManageCatalog(), 403);

        $q = trim((string) $request->get('q', ''));
        $status = trim((string) $request->get('status', ''));
        $perPage = min(50, max(1, (int) $request->get('per_page', 30)));

        $products = Product::with(['images', 'brands:id,name', 'colorOptions'])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($w) use ($like) {
                    $w->where('name', 'like', $like)
                        ->orWhere('sku', 'like', $like)
                        ->orWhere('model_article', 'like', $like)
                        ->orWhere('brand', 'like', $like);
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'hidden', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'data' => collect($products->items())->map(fn (Product $p) => $this->present($p))->values(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->canManageCatalog(), 403);
        $data = $this->validated($request);
        $product = Product::create($data);
        $this->syncColorAvailability($product, $request);
        $this->syncSizeOptions($product, $request);
        $this->storeImage($request, $product);
        $product->ensureSkuAssigned();

        return response()->json([
            'message' => 'Product created.',
            'data' => $this->present($product->fresh(['images', 'brands', 'colorOptions', 'sizeOptions'])),
        ], 201);
    }

    public function update(Request $request, Product $product)
    {
        abort_unless($request->user()?->canManageCatalog(), 403);
        $data = $this->validated($request, $product);
        $product->fill($data)->save();
        $this->syncColorAvailability($product, $request);
        $this->syncSizeOptions($product, $request);
        $this->storeImage($request, $product);
        $product->ensureSkuAssigned();

        return response()->json([
            'message' => 'Product updated.',
            'data' => $this->present($product->fresh(['images', 'brands', 'colorOptions', 'sizeOptions'])),
        ]);
    }

    public function destroy(Request $request, Product $product)
    {
        abort_unless($request->user()?->canManageCatalog(), 403);
        $product->delete();

        return response()->json(['message' => 'Product deleted.']);
    }

    private function storeImage(Request $request, Product $product): void
    {
        if (! $request->hasFile('image')) {
            return;
        }

        $request->validate([
            'image' => 'image|max:5120',
        ]);

        $path = $this->images->storeCompressed($request->file('image'));
        $product->update(['image' => $path]);

        ProductMedia::where('product_id', $product->id)->where('is_primary', true)->update(['is_primary' => false]);

        ProductMedia::create([
            'product_id' => $product->id,
            'type' => 'image',
            'path' => $path,
            'original_name' => $request->file('image')->getClientOriginalName(),
            'sort_order' => 0,
            'is_primary' => true,
        ]);
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        // Support multipart: sizes/colors as CSV or JSON string.
        if (is_string($request->input('sizes'))) {
            $request->merge(['sizes' => $this->parseList($request->input('sizes'))]);
        }
        if (is_string($request->input('colors'))) {
            $request->merge(['colors' => $this->parseList($request->input('colors'))]);
        }
        if (is_string($request->input('unavailable_colors'))) {
            $request->merge(['unavailable_colors' => $this->parseList($request->input('unavailable_colors'))]);
        }
        if (is_string($request->input('color_prices'))) {
            $request->merge(['color_prices' => $this->parsePriceMap($request->input('color_prices'))]);
        }

        $data = $request->validate([
            'name' => 'required|string|max:160',
            'model_article' => 'nullable|string|max:160',
            'sku' => ['nullable', 'string', 'max:180', Rule::unique('products', 'sku')->ignore($product?->id)],
            'brand' => 'nullable|string|max:120',
            'description' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'unit' => 'nullable|string|max:40',
            'sizes' => 'nullable|array',
            'sizes.*' => 'string|max:40',
            'colors' => 'nullable|array',
            'colors.*' => 'string|max:40',
            'unavailable_colors' => 'nullable|array',
            'unavailable_colors.*' => 'string|max:40',
            'color_prices' => 'nullable|array',
            'color_prices.*' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
        ]);

        $name = trim((string) $data['name']);
        $model = trim((string) ($data['model_article'] ?? $name)) ?: $name;
        $sizes = array_values(array_filter(
            array_map(fn ($s) => trim((string) $s), $data['sizes'] ?? []),
            fn ($s) => $s !== ''
        ));
        $colors = array_values(array_filter(
            array_map(fn ($c) => trim((string) $c), $data['colors'] ?? []),
            fn ($c) => $c !== ''
        ));

        if (Product::findByArticleAndSizes($model, $sizes, $product?->id)) {
            $sizeLabel = $sizes ? ' and size "'.implode(', ', $sizes).'"' : '';
            throw ValidationException::withMessages([
                'model_article' => "Product with model_article \"{$model}\"{$sizeLabel} already exists.",
            ]);
        }

        $sku = isset($data['sku']) && trim((string) $data['sku']) !== '' ? trim((string) $data['sku']) : null;
        $brand = isset($data['brand']) && trim((string) $data['brand']) !== '' ? trim((string) $data['brand']) : null;
        $description = isset($data['description']) && trim((string) $data['description']) !== '' ? trim((string) $data['description']) : null;
        $unit = isset($data['unit']) && trim((string) $data['unit']) !== '' ? trim((string) $data['unit']) : 'Pairs';

        $payload = [
            'name' => $name,
            'model_article' => $model,
            'sku' => $sku,
            'brand' => $brand,
            'description' => $description,
            'price' => $data['price'] ?? 0,
            'stock' => $data['stock'] ?? 0,
            'unit' => $unit,
            'sizes' => $sizes,
            'colors' => $colors,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : ($product?->is_active ?? true),
            'is_featured' => $request->has('is_featured') ? $request->boolean('is_featured') : ($product?->is_featured ?? false),
        ];

        if (! $product) {
            $payload['slug'] = Str::slug($model).'-'.Str::lower(Str::random(4));
        }

        return $payload;
    }

    private function parseList(mixed $value): array
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return [];
        }
        if (str_starts_with($raw, '[')) {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[,|]/', $raw) ?: [])));
    }

    /** Parse "Black:899,White:850" or JSON object into [name => price]. */
    private function parsePriceMap(mixed $value): array
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $key => $price) {
                $name = trim((string) $key);
                if ($name !== '' && is_numeric($price)) {
                    $out[$name] = (float) $price;
                }
            }

            return $out;
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return [];
        }
        if (str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $this->parsePriceMap($decoded) : [];
        }

        $out = [];
        foreach (preg_split('/[,;]+/', $raw) ?: [] as $part) {
            $part = trim((string) $part);
            if (! preg_match('/^(.+?)\s*[:=]\s*(.+)$/', $part, $m)) {
                continue;
            }
            $name = trim($m[1]);
            $price = trim($m[2]);
            if ($name !== '' && is_numeric($price)) {
                $out[$name] = (float) $price;
            }
        }

        return $out;
    }

    private function syncColorAvailability(Product $product, Request $request): void
    {
        if (! $request->exists('colors') && ! $request->exists('unavailable_colors')) {
            return;
        }

        $colorNames = collect($request->input('colors', []))
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique(fn ($name) => strtolower($name))
            ->values();
        $unavailableNames = collect($request->input('unavailable_colors', []))
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique(fn ($name) => strtolower($name))
            ->values();

        foreach ($unavailableNames as $name) {
            if (! $colorNames->contains(fn ($c) => strtolower($c) === strtolower($name))) {
                $colorNames->push($name);
            }
        }

        $priceMap = collect($request->input('color_prices', []))
            ->mapWithKeys(function ($value, $key) {
                $name = is_string($key) ? trim($key) : '';
                if ($name === '' || ! is_numeric($value)) {
                    return [];
                }

                return [strtolower($name) => (float) $value];
            });
        $existing = $product->colorOptions()->get()->keyBy('id');
        $sync = [];
        foreach ($colorNames as $name) {
            $slug = Str::slug($name);
            $color = Color::query()
                ->where(function ($q) use ($slug, $name) {
                    $q->where('slug', $slug)
                        ->orWhereRaw('LOWER(name) = ?', [strtolower($name)]);
                })
                ->first();
            if (! $color) {
                $color = Color::create([
                    'name' => $name,
                    'slug' => $slug ?: Str::slug($name.'-'.Str::random(3)),
                    'is_active' => true,
                    'sort_order' => 0,
                ]);
            }
            $prev = $existing->get($color->id);
            $key = strtolower($name);
            $mainPrice = (float) ($request->input('price', $product->price ?? 0));
            $price = $priceMap->has($key)
                ? $priceMap->get($key)
                : $mainPrice;
            $imagePath = $prev?->pivot?->image_path;
            if ($request->hasFile('color_images.'.$name)) {
                $imagePath = $this->images->storeCompressed($request->file('color_images.'.$name));
            } elseif ($request->hasFile('color_images.'.$color->id)) {
                $imagePath = $this->images->storeCompressed($request->file('color_images.'.$color->id));
            }

            $sync[(int) $color->id] = [
                'is_available' => ! $unavailableNames->contains(fn ($n) => strtolower($n) === strtolower($name)),
                'price' => $price,
                'image_path' => $imagePath,
            ];
        }

        $product->colorOptions()->sync($sync);
        $product->update([
            'colors' => $colorNames
                ->reject(fn ($name) => $unavailableNames->contains(fn ($n) => strtolower($n) === strtolower($name)))
                ->values()
                ->all(),
        ]);
    }

    private function syncSizeOptions(Product $product, Request $request): void
    {
        if (! $request->exists('sizes')) {
            return;
        }

        $sizeNames = collect($request->input('sizes', []))
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique(fn ($name) => mb_strtolower($name))
            ->values();

        $sizeIds = [];
        foreach ($sizeNames as $name) {
            $slug = Str::slug($name);
            $size = Size::query()
                ->where(function ($q) use ($slug, $name) {
                    $q->where('slug', $slug)
                        ->orWhereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)]);
                })
                ->first();
            if (! $size) {
                $size = Size::create([
                    'name' => $name,
                    'slug' => $slug ?: Str::slug($name.'-'.Str::random(3)),
                    'is_active' => true,
                    'sort_order' => 0,
                ]);
            }
            $sizeIds[] = (int) $size->id;
        }

        $product->sizeOptions()->sync($sizeIds);
    }

    private function present(Product $product): array
    {
        $row = CatalogProduct::present($product);
        $row['is_active'] = (bool) $product->is_active;
        $row['is_featured'] = (bool) $product->is_featured;
        $row['stock'] = (int) ($product->stock ?? 0);
        $row['description'] = $product->description;

        return $row;
    }
}
