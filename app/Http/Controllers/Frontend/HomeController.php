<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Gender;
use App\Models\HomeSlider;
use App\Models\Product;
use App\Models\Size;
use App\Models\Style;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class HomeController extends Controller
{
    public function home()
    {
        $topIds = DB::table('order_items')
            ->select('product_id', DB::raw('SUM(quantity) as sold_qty'))
            ->whereNotNull('product_id')
            ->groupBy('product_id')
            ->orderByDesc('sold_qty')
            ->limit(8)
            ->pluck('sold_qty', 'product_id');

        $topSelling = $topIds->isEmpty()
            ? collect()
            : Product::with(['images', 'brands', 'styles', 'sizeOptions', 'colorOptions'])
                ->whereIn('id', $topIds->keys())
                ->where('is_active', true)
                ->get()
                ->sortByDesc(fn (Product $p) => (int) ($topIds[$p->id] ?? 0))
                ->values();

        return view('frontend.home', [
            'sliders' => HomeSlider::active()->get(),
            'featured' => Product::with(['images', 'brands', 'categories', 'styles', 'sizeOptions', 'colorOptions'])
                ->where('is_active', true)
                ->where('is_featured', true)
                ->latest()
                ->take(8)
                ->get(),
            'products' => Product::with(['images', 'brands', 'styles', 'sizeOptions', 'colorOptions'])
                ->where('is_active', true)
                ->latest()
                ->take(8)
                ->get(),
            'topSelling' => $topSelling,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->take(8)->get(),
            'mainBrands' => $this->mainBrands(),
        ]);
    }

    protected function mainBrands()
    {
        return Brand::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name')->select(['id', 'name', 'slug', 'parent_id', 'sort_order'])])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'parent_id', 'sort_order']);
    }

    public function about()
    {
        return view('frontend.about');
    }

    public function products(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->get('q', '')),
            'brand' => trim((string) $request->get('brand', '')),
            'category' => trim((string) $request->get('category', '')),
            'gender' => trim((string) $request->get('gender', '')),
            'style' => trim((string) $request->get('style', '')),
            'color' => trim((string) $request->get('color', '')),
            'size' => trim((string) $request->get('size', '')),
            'sort' => trim((string) $request->get('sort', 'latest')),
        ];

        $products = Product::with(['images', 'brands', 'categories', 'genders', 'styles', 'sizeOptions', 'colorOptions'])
            ->where('is_active', true)
            ->when($filters['q'] !== '', fn ($q) => $q->where(function ($w) use ($filters) {
                $like = '%'.$filters['q'].'%';
                $w->where('model_article', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('sku', 'like', $like);
            }))
            ->when($filters['category'] !== '', fn ($q) => $q->whereHas('categories', fn ($c) => $c->where('slug', $filters['category'])))
            ->when($filters['gender'] !== '', fn ($q) => $q->whereHas('genders', fn ($g) => $g->where('slug', $filters['gender'])))
            ->when($filters['style'] !== '', fn ($q) => $q->whereHas('styles', fn ($s) => $s->where('slug', $filters['style'])))
            ->when($filters['color'] !== '', fn ($q) => $q->whereHas('colorOptions', fn ($c) => $c->where('slug', $filters['color'])))
            ->when($filters['size'] !== '', fn ($q) => $q->whereHas('sizeOptions', fn ($s) => $s->where('slug', $filters['size'])))
            ->when($filters['brand'] !== '', function ($q) use ($filters) {
                $brand = Brand::with('children:id,parent_id,slug,name')->where('slug', $filters['brand'])->first();
                $slugs = $brand
                    ? collect([$brand->slug])->merge($brand->parent_id ? [] : $brand->children->pluck('slug'))->filter()->unique()->values()->all()
                    : [$filters['brand']];
                $q->where(function ($w) use ($slugs) {
                    $w->whereHas('brands', fn ($b) => $b->whereIn('slug', $slugs));
                    foreach ($slugs as $slug) {
                        $w->orWhereRaw("LOWER(REPLACE(COALESCE(brand, ''), ' ', '-')) = ?", [strtolower($slug)]);
                    }
                });
            })
            ->when($filters['sort'] === 'price_asc', fn ($q) => $q->orderByRaw('COALESCE(sale_price, price) asc'))
            ->when($filters['sort'] === 'price_desc', fn ($q) => $q->orderByRaw('COALESCE(sale_price, price) desc'))
            ->when($filters['sort'] === 'name', fn ($q) => $q->orderBy('model_article')->orderBy('name'))
            ->when(! in_array($filters['sort'], ['price_asc', 'price_desc', 'name'], true), fn ($q) => $q->latest())
            ->paginate(12)
            ->withQueryString();

        $activeCount = collect($filters)
            ->except('sort')
            ->filter(fn ($v) => $v !== '')
            ->count();

        $categories = Category::where('is_active', true)->orderBy('name')->get();
        if ($filters['brand'] !== '') {
            $brand = Brand::with('children:id,parent_id')->where('slug', $filters['brand'])->first();
            if ($brand) {
                $brandIds = $brand->filterIds();
                $categories = Category::where('is_active', true)
                    ->where(function ($q) use ($brandIds) {
                        $q->whereIn('id', function ($sub) use ($brandIds) {
                            $sub->from('product_category')
                                ->select('category_id')
                                ->whereIn('product_id', function ($p) use ($brandIds) {
                                    $p->from('product_brand')->select('product_id')->whereIn('brand_id', $brandIds);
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
                    ->orderBy('name')
                    ->get();
            } else {
                $categories = collect();
            }
        }

        return view('frontend.products', [
            'products' => $products,
            'filters' => $filters,
            'activeCount' => $activeCount,
            'categories' => $categories,
            'brands' => Brand::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'parent_id']),
            'mainBrands' => $this->mainBrands(),
            'genders' => Gender::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']),
            'styles' => Style::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']),
            'colors' => Color::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']),
            'sizes' => Size::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function productShow(string $slug)
    {
        $product = Product::with([
            'images', 'videos', 'brands', 'categories', 'genders', 'styles', 'colorOptions', 'sizeOptions', 'otherOptions',
        ])->where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('frontend.product-show', compact('product'));
    }

    public function services()
    {
        return view('frontend.services');
    }

    public function testimonials()
    {
        return view('frontend.testimonials');
    }

    public function contact()
    {
        return view('frontend.contact');
    }

    public function contactStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email',
            'phone' => 'nullable|string|max:20',
            'message' => 'required|string|max:2000',
        ]);

        // Logged locally; can wire SMTP later
        logger()->info('Contact form', $data);

        return back()->with('success', 'Thanks! We received your message and will contact you soon.');
    }
}
