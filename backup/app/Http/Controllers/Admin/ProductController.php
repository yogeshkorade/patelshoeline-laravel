<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Gender;
use App\Models\OtherOption;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\Size;
use App\Models\Style;
use App\Services\ImageCompressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct(private ImageCompressService $images) {}

    public function index(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->get('q', '')),
            'brand_id' => (int) $request->get('brand_id', 0),
            'category_id' => (int) $request->get('category_id', 0),
            'gender_id' => (int) $request->get('gender_id', 0),
            'style_id' => (int) $request->get('style_id', 0),
            'color_id' => (int) $request->get('color_id', 0),
            'size_id' => (int) $request->get('size_id', 0),
            'status' => trim((string) $request->get('status', '')),
        ];

        $products = Product::with([
            'categories', 'genders', 'styles', 'brands', 'colorOptions', 'sizeOptions', 'otherOptions', 'images',
        ])
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $like = '%'.$filters['q'].'%';
                $q->where(function ($w) use ($like) {
                    $w->where('model_article', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('sku', 'like', $like);
                });
            })
            ->when($filters['brand_id'] > 0, function ($q) use ($filters) {
                $brandId = $filters['brand_id'];
                $brandName = Brand::where('id', $brandId)->value('name');
                $q->where(function ($w) use ($brandId, $brandName) {
                    $w->whereHas('brands', fn ($b) => $b->where('brands.id', $brandId));
                    if ($brandName) {
                        $w->orWhere('brand', $brandName);
                    }
                });
            })
            ->when($filters['category_id'] > 0, fn ($q) => $q->whereHas('categories', fn ($c) => $c->where('categories.id', $filters['category_id'])))
            ->when($filters['gender_id'] > 0, fn ($q) => $q->whereHas('genders', fn ($g) => $g->where('genders.id', $filters['gender_id'])))
            ->when($filters['style_id'] > 0, fn ($q) => $q->whereHas('styles', fn ($s) => $s->where('styles.id', $filters['style_id'])))
            ->when($filters['color_id'] > 0, fn ($q) => $q->whereHas('colorOptions', fn ($c) => $c->where('colors.id', $filters['color_id'])))
            ->when($filters['size_id'] > 0, fn ($q) => $q->whereHas('sizeOptions', fn ($s) => $s->where('sizes.id', $filters['size_id'])))
            ->when($filters['status'] === 'active', fn ($q) => $q->where('is_active', true))
            ->when($filters['status'] === 'hidden', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->get();

        $brands = Brand::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $categories = Category::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $genders = Gender::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $styles = Style::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $colors = Color::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $sizes = Size::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $brandId = $filters['brand_id'];
        $activeCount = collect($filters)->filter(fn ($v) => $v !== '' && $v !== 0)->count();

        return view('admin.products.index', compact(
            'products', 'filters', 'brands', 'categories', 'genders', 'styles', 'colors', 'sizes', 'brandId', 'activeCount'
        ));
    }

    public function create()
    {
        return view('admin.products.form', $this->formData(new Product));
    }

    public function store(Request $request)
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create($this->baseData($request));
            $this->syncRelations($product, $request);
            $this->storeMedia($product, $request);

            return $product;
        });

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function show(Product $product)
    {
        $product->load([
            'categories', 'genders', 'styles', 'brands', 'colorOptions', 'sizeOptions', 'otherOptions', 'images', 'videos',
        ]);

        return view('admin.products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $product->load(['categories', 'genders', 'styles', 'brands', 'colorOptions', 'sizeOptions', 'otherOptions', 'media']);

        return view('admin.products.form', $this->formData($product));
    }

    public function update(Request $request, Product $product)
    {
        DB::transaction(function () use ($request, $product) {
            $product->update($this->baseData($request, $product));
            $this->syncRelations($product, $request);
            $this->storeMedia($product, $request);

            if ($request->filled('remove_media')) {
                foreach ((array) $request->remove_media as $mediaId) {
                    $media = $product->media()->where('id', $mediaId)->first();
                    if ($media) {
                        Storage::disk('public')->delete($media->path);
                        $media->delete();
                    }
                }
            }
        });

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        foreach ($product->media as $media) {
            Storage::disk('public')->delete($media->path);
        }
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'genders' => Gender::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'styles' => Style::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(),
            'colors' => Color::where('is_active', true)->orderBy('name')->get(),
            'sizes' => Size::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'others' => OtherOption::where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function baseData(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'model_article' => 'required|string|max:180',
            'sku' => 'nullable|string|max:60|unique:products,sku,'.($product?->id ?? 'NULL'),
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'video_url' => 'nullable|url|max:255',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'categories' => 'required|array|min:1',
            'categories.*' => 'integer|exists:categories,id',
            'genders' => 'nullable|array',
            'styles' => 'nullable|array',
            'brands' => 'nullable|array',
            'colors' => 'nullable|array',
            'sizes' => 'nullable|array',
            'others' => 'nullable|array',
            'images.*' => 'nullable|image|max:5120',
            'video_file' => 'nullable|mimetypes:video/mp4,video/webm,video/quicktime|max:51200',
        ]);

        return [
            'model_article' => $data['model_article'],
            'name' => $data['model_article'],
            'sku' => $data['sku'] ?? null,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'sale_price' => $data['sale_price'] ?? null,
            'stock' => $data['stock'],
            'video_url' => $data['video_url'] ?? null,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'slug' => $product?->slug ?: Str::slug($data['model_article']).'-'.Str::lower(Str::random(4)),
            'category_id' => ($data['categories'][0] ?? null),
        ];
    }

    private function syncRelations(Product $product, Request $request): void
    {
        $product->categories()->sync($request->input('categories', []));
        $product->genders()->sync($request->input('genders', []));
        $product->styles()->sync($request->input('styles', []));
        $product->brands()->sync($request->input('brands', []));
        $product->colorOptions()->sync($request->input('colors', []));
        $product->sizeOptions()->sync($request->input('sizes', []));
        $product->otherOptions()->sync($request->input('others', []));
    }

    private function storeMedia(Product $product, Request $request): void
    {
        $sort = (int) $product->media()->max('sort_order');

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $path = $this->images->storeCompressed($file);
                $sort++;
                ProductMedia::create([
                    'product_id' => $product->id,
                    'type' => 'image',
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'sort_order' => $sort,
                    'is_primary' => $product->images()->count() === 0,
                ]);
            }

            $primary = $product->images()->orderByDesc('is_primary')->orderBy('sort_order')->first();
            if ($primary) {
                $product->update(['image' => $primary->path]);
            }
        }

        if ($request->hasFile('video_file')) {
            $path = $this->images->storeVideo($request->file('video_file'));
            ProductMedia::create([
                'product_id' => $product->id,
                'type' => 'video',
                'path' => $path,
                'original_name' => $request->file('video_file')->getClientOriginalName(),
                'sort_order' => ++$sort,
            ]);
        }
    }
}
