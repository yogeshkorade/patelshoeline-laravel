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
            'categories', 'genders', 'styles', 'brands.parent', 'colorOptions', 'sizeOptions', 'otherOptions', 'images',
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
                $brand = Brand::with('children:id,parent_id')->find($filters['brand_id']);
                if (! $brand) {
                    return;
                }
                $brandIds = $brand->filterIds();
                $brandNames = Brand::whereIn('id', $brandIds)->pluck('name')->filter()->all();
                $q->where(function ($w) use ($brandIds, $brandNames) {
                    $w->whereHas('brands', fn ($b) => $b->whereIn('brands.id', $brandIds));
                    foreach ($brandNames as $brandName) {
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

        $brands = Brand::query()
            ->with('parent:id,name')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id', 'sort_order']);

        $mainBrands = Brand::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('sort_order')->orderBy('name')->select(['id', 'name', 'parent_id', 'sort_order', 'logo_path'])])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id', 'sort_order', 'logo_path']);

        $brandId = $filters['brand_id'];
        $selectedBrand = $brandId > 0 ? $brands->firstWhere('id', $brandId) : null;
        if ($brandId > 0) {
            $brandIds = $selectedBrand?->filterIds() ?: [$brandId];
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
                            ->whereIn('id', function ($p) use ($brandIds) {
                                $p->from('product_brand')->select('product_id')->whereIn('brand_id', $brandIds);
                            });
                    });
                })
                ->orderBy('name')
                ->get(['id', 'name']);
        } else {
            $categories = Category::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        }
        $genders = Gender::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $styles = Style::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $colors = Color::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $sizes = Size::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $expandedBrandId = $selectedBrand
            ? (int) ($selectedBrand->parent_id ?: $selectedBrand->id)
            : 0;
        $activeCount = collect($filters)->filter(fn ($v) => $v !== '' && $v !== 0)->count();

        return view('admin.products.index', compact(
            'products', 'filters', 'brands', 'mainBrands', 'categories', 'genders', 'styles', 'colors', 'sizes',
            'brandId', 'expandedBrandId', 'activeCount'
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
            $product->ensureSkuAssigned();

            return $product->fresh();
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
            $product->ensureSkuAssigned();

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
        try {
            $product->load('media');
            foreach ($product->media as $media) {
                Storage::disk('public')->delete($media->path);
            }
            $product->delete();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'This product could not be deleted. Remove it from open orders first, or deactivate it.');
        }

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    public function toggleActive(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', $product->is_active ? 'Product activated.' : 'Product deactivated.');
    }

    public function toggleColorAvailability(Product $product, Color $color)
    {
        $attached = $product->colorOptions()->where('colors.id', $color->id)->first();
        abort_unless($attached, 404);

        $currentlyAvailable = $product->isColorAvailable($attached);
        $nextAvailable = ! $currentlyAvailable;

        $product->colorOptions()->updateExistingPivot($color->id, [
            'is_available' => $nextAvailable,
        ]);

        $label = $color->name ?: 'Color';
        $message = $nextAvailable
            ? "{$label} marked available on {$product->model_article}."
            : "{$label} marked not available on {$product->model_article}.";

        return back()->with('success', $message);
    }

    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:products,id',
            'action' => 'required|in:activate,deactivate',
        ]);

        $active = $data['action'] === 'activate';
        $count = Product::whereIn('id', $data['ids'])->update(['is_active' => $active]);

        return back()->with('success', ($active ? 'Activated' : 'Deactivated')." {$count} product(s).");
    }

    public function importSample()
    {
        $headers = [
            'model_article',
            'sku',
            'price',
            'sale_price',
            'unit',
            'brand',
            'category',
            'gender',
            'style',
            'colors',
            'color_prices',
            'color_images',
            'sizes',
            'description',
            'primary_image',
            'other_images',
            'is_active',
            'is_featured',
        ];
        $sample = [
            ['PSL-Runner-X-7', '', '899', '', 'Pairs', 'Patel Shoe Line', 'Sports', 'Men', 'Sports', 'Black,White', 'Black:899,White:850', 'Black:PSL-Runner-X_Black.jpg,White:PSL-Runner-X_White.jpg', '7', 'Lightweight runner size 7', 'PSL-Runner-X.jpg', '', '1', '0'],
            ['PSL-Comfort-Slipper', 'PSL-SLIP-01', '349', '', 'Pairs', 'Patel Shoe Line', 'Casual', 'Unisex', 'Slippers', 'Brown', '', '', 'Unit size', 'Daily wear slipper', '', '', '1', '0'],
        ];

        $filename = 'product-import-sample.csv';
        $callback = function () use ($headers, $sample) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($sample as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:10240',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        if (in_array($ext, ['xlsx', 'xls'], true)) {
            return back()->with('error', 'Please save the Excel file as CSV (File → Save As → CSV) and upload that. Sample download is CSV and opens in Excel.');
        }

        $handle = fopen($file->getRealPath(), 'r');
        if (! $handle) {
            return back()->with('error', 'Could not read the uploaded file.');
        }

        $headerRow = fgetcsv($handle);
        if (! $headerRow) {
            fclose($handle);

            return back()->with('error', 'File is empty.');
        }

        $headers = array_map(function ($h) {
            $h = strtolower(trim((string) $h));
            $h = preg_replace('/^\xEF\xBB\xBF/', '', $h) ?: $h;

            return str_replace([' ', '-'], '_', $h);
        }, $headerRow);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $imagesLinked = 0;
        $errors = [];
        $rowNum = 1;
        $imageIndex = $this->buildImportImageIndex();

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $data = [];
            foreach ($headers as $i => $key) {
                // Trim every cell (including NBSP from Excel) and normalize comma-separated items.
                $data[$key] = $this->cleanImportCell((string) ($row[$i] ?? ''), $key);
            }

            $article = $this->trimValue((string) ($data['model_article'] ?? $data['article'] ?? $data['name'] ?? ''));
            if ($article === '') {
                $skipped++;
                $errors[] = "Row {$rowNum}: model_article is required.";
                continue;
            }
            $data['model_article'] = $article;

            try {
                DB::transaction(function () use ($data, $article, $imageIndex, $rowNum, &$created, &$updated, &$imagesLinked, &$errors) {
                    $rowNotes = [];

                    $categoryIds = $this->resolveOptionIds(Category::class, $data['category'] ?? $data['categories'] ?? '', 'Category', $rowNotes);
                    $brandIds = $this->resolveOptionIds(Brand::class, $data['brand'] ?? $data['brands'] ?? '', 'Brand', $rowNotes);
                    $genderIds = $this->resolveOptionIds(Gender::class, $data['gender'] ?? $data['genders'] ?? '', 'Gender', $rowNotes);
                    $styleIds = $this->resolveOptionIds(Style::class, $data['style'] ?? $data['styles'] ?? '', 'Style', $rowNotes);
                    $colorIds = $this->resolveOptionIds(Color::class, $data['color'] ?? $data['colors'] ?? '', 'Color', $rowNotes);
                    $sizeIds = $this->resolveOptionIds(Size::class, $data['size'] ?? $data['sizes'] ?? '', 'Size', $rowNotes);

                    $sku = trim((string) ($data['sku'] ?? ''));
                    $sku = $sku !== '' ? $sku : null;
                    $sizeNames = $sizeIds
                        ? Size::whereIn('id', $sizeIds)->pluck('name')->all()
                        : [];
                    $product = null;
                    if ($sku) {
                        $product = Product::where('sku', $sku)->first();
                    }
                    // Same model_article + size → update existing (allow same model_article for different sizes).
                    // If no size given on the row, fall back to matching by model_article so updates still work.
                    if (! $product) {
                        $product = Product::findByArticleAndSizes($article, $sizeNames);
                        if (! $product && empty($sizeNames)) {
                            $product = Product::query()
                                ->whereRaw('LOWER(TRIM(model_article)) = ?', [mb_strtolower($article)])
                                ->first();
                        }
                        if ($product) {
                            $sizeLabel = $sizeNames ? ' (size: '.implode(', ', $sizeNames).')' : '';
                            $rowNotes[] = "model_article \"{$article}\"{$sizeLabel} already exists — updated product #{$product->id}.";
                        }
                    }

                    if (! $categoryIds && ! $product) {
                        throw new \RuntimeException('category is required (or provide an existing SKU / model_article + size to update).');
                    }

                    $payload = [
                        'model_article' => $article,
                        'name' => $article,
                        'description' => ($data['description'] ?? '') !== '' ? $data['description'] : null,
                        'price' => is_numeric($data['price'] ?? null) ? (float) $data['price'] : 0,
                        'sale_price' => is_numeric($data['sale_price'] ?? null) ? (float) $data['sale_price'] : null,
                        'unit' => ($data['unit'] ?? '') !== '' ? $data['unit'] : 'Pairs',
                        'is_active' => $this->importBool($data['is_active'] ?? '1', true),
                        'is_featured' => $this->importBool($data['is_featured'] ?? '0', false),
                        'brand' => ($data['brand'] ?? '') !== '' ? $data['brand'] : null,
                    ];

                    // Only set SKU when provided; blank → generate after colors sync (same as Add Product).
                    if ($sku) {
                        $payload['sku'] = $sku;
                    }

                    if ($categoryIds) {
                        $payload['category_id'] = $categoryIds[0];
                    }

                    if ($product) {
                        $product->update($payload);
                        $updated++;
                    } else {
                        $payload['slug'] = Str::slug($article).'-'.Str::lower(Str::random(4));
                        if (! $sku) {
                            $payload['sku'] = null;
                        }
                        $product = Product::create($payload);
                        $created++;
                    }

                    if ($categoryIds) {
                        $product->categories()->sync($categoryIds);
                    }
                    if ($brandIds) {
                        $product->brands()->sync($brandIds);
                    }
                    if ($genderIds) {
                        $product->genders()->sync($genderIds);
                    }
                    if ($styleIds) {
                        $product->styles()->sync($styleIds);
                    }
                    if ($colorIds) {
                        $colorPriceMap = $this->parseNamedMap($data['color_prices'] ?? $data['color_price'] ?? '');
                        $rawColorImages = $this->trimValue((string) ($data['color_images'] ?? $data['color_image'] ?? ''));
                        $colorImageMap = $this->parseNamedMap($rawColorImages);
                        // Positional list for entries without "Color:" prefix (aligned with colors order).
                        $positionalColorImages = [];
                        if ($rawColorImages !== '') {
                            foreach (preg_split('/[,;|]+/', $rawColorImages) ?: [] as $part) {
                                $part = $this->trimValue((string) $part);
                                if ($part !== '' && ! preg_match('/^.+?\s*[:=]\s*.+$/', $part)) {
                                    $positionalColorImages[] = $part;
                                }
                            }
                        }
                        $existingColors = $product->colorOptions()->get()->keyBy('id');
                        $colorSync = [];
                        foreach ($colorIds as $colorIdx => $colorId) {
                            $color = Color::find($colorId);
                            $nameKey = strtolower(trim((string) ($color?->name ?? '')));
                            $slugKey = strtolower(trim((string) ($color?->slug ?? '')));
                            $codeKey = strtolower(trim((string) ($color?->code ?? '')));
                            $prev = $existingColors->get($colorId);
                            $override = $colorPriceMap[$nameKey] ?? $colorPriceMap[$slugKey] ?? ($codeKey !== '' ? ($colorPriceMap[$codeKey] ?? null) : null);
                            $mainPrice = (float) ($payload['price'] ?? 0);
                            $price = $mainPrice;
                            if ($override !== null && $override !== '' && is_numeric($override)) {
                                $price = (float) $override;
                            }

                            $imagePath = $prev?->pivot?->image_path;
                            $imageToken = $colorImageMap[$nameKey]
                                ?? $colorImageMap[$slugKey]
                                ?? ($codeKey !== '' ? ($colorImageMap[$codeKey] ?? null) : null)
                                ?? ($positionalColorImages[$colorIdx] ?? null);
                            if ($imageToken) {
                                $resolved = $this->resolveImportColorImagePath($imageToken, $imageIndex);
                                if ($resolved) {
                                    $imagePath = $resolved;
                                    $imagesLinked++;
                                } else {
                                    $rowNotes[] = "Color image \"{$imageToken}\" not found for {$color?->name}.";
                                }
                            } elseif ($color) {
                                $auto = $this->autoMatchImportColorImage($article, $color, $sizeNames, $imageIndex);
                                if ($auto) {
                                    $imagePath = $auto;
                                    $imagesLinked++;
                                }
                            }

                            $colorSync[$colorId] = [
                                'is_available' => $prev ? $product->isColorAvailable($prev) : true,
                                'price' => $price,
                                'image_path' => $imagePath,
                            ];
                        }
                        $product->colorOptions()->sync($colorSync);
                    }
                    if ($sizeIds) {
                        $product->sizeOptions()->sync($sizeIds);
                    }

                    // Match Add Product: after options sync, auto-generate SKU when blank.
                    $hadSku = trim((string) ($product->sku ?? '')) !== '';
                    $product->ensureSkuAssigned();
                    $product->refresh();
                    if (! $hadSku && trim((string) ($product->sku ?? '')) !== '') {
                        $rowNotes[] = 'SKU was blank — generated "'.$product->sku.'".';
                    }

                    $linked = $this->attachImportImages($product, $data, $imageIndex);
                    $imagesLinked += $linked;

                    foreach ($rowNotes as $note) {
                        $errors[] = "Row {$rowNum}: {$note}";
                    }
                });
            } catch (\Throwable $e) {
                $skipped++;
                $errors[] = "Row {$rowNum}: ".$e->getMessage();
            }
        }

        fclose($handle);

        $message = "Import done. Created {$created}, updated {$updated}, images linked {$imagesLinked}, skipped {$skipped}.";
        if ($errors) {
            $message .= ' See import log below ('.count($errors).' note(s)).';
        }

        return back()
            ->with($skipped && ! $created && ! $updated ? 'error' : 'success', $message)
            ->with('import_errors', $errors);
    }

    /** Folder where admins drop product photos before CSV import. */
    private function importImagesFolder(): string
    {
        $path = public_path('uploads/import-images');
        if (! is_dir($path)) {
            @mkdir($path, 0755, true);
        }

        return $path;
    }

    /**
     * Index import folder files by SKU / model / model_color keys.
     * Naming examples:
     *  - SKU.jpg, SKU_2.jpg
     *  - Model.jpg, Model_Black.jpg, Model_Black_2.jpg
     *
     * @return array{by_key: array<string, list<array{path:string,name:string,seq:int}>>, by_name: array<string, string>}
     */
    private function buildImportImageIndex(): array
    {
        $folder = $this->importImagesFolder();
        $byKey = [];
        $byName = [];
        $byStem = [];
        $files = @scandir($folder) ?: [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || $file === 'README.txt') {
                continue;
            }
            $full = $folder.DIRECTORY_SEPARATOR.$file;
            if (! is_file($full)) {
                continue;
            }
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                continue;
            }

            $byName[strtolower($file)] = $full;
            $rawStem = pathinfo($file, PATHINFO_FILENAME);
            $stemKey = strtolower($rawStem);
            if ($stemKey !== '' && ! isset($byStem[$stemKey])) {
                $byStem[$stemKey] = $full;
            }
            $base = $rawStem;
            $seq = 1;
            if (preg_match('/^(.*?)(?:[_-](\d+))$/', $base, $m)) {
                $base = $m[1];
                $seq = max(1, (int) $m[2]);
            }
            $key = $this->normalizeImportImageKey($base);
            if ($key === '') {
                continue;
            }
            $byKey[$key][] = ['path' => $full, 'name' => $file, 'seq' => $seq];
        }

        foreach ($byKey as $key => $list) {
            usort($list, fn ($a, $b) => $a['seq'] <=> $b['seq'] ?: strcmp($a['name'], $b['name']));
            $byKey[$key] = $list;
        }

        return ['by_key' => $byKey, 'by_name' => $byName, 'by_stem' => $byStem];
    }

    private function normalizeImportImageKey(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/\s+/', '-', $value) ?: $value;

        return preg_replace('/[^a-z0-9._-]+/', '', $value) ?: '';
    }

    /**
     * Attach images from import folder.
     * Priority: primary_image + other_images → images → SKU → model_color → model.
     *
     * @param  array{by_key: array<string, list<array{path:string,name:string,seq:int}>>, by_name: array<string, string>}  $imageIndex
     */
    private function attachImportImages(Product $product, array $data, array $imageIndex): int
    {
        $files = [];
        $seen = [];

        $pushNamed = function (string $raw) use (&$files, &$seen, $imageIndex): void {
            foreach (preg_split('/[,|;]+/', $raw) ?: [] as $name) {
                $name = trim((string) $name);
                if ($name === '') {
                    continue;
                }
                $name = basename(str_replace('\\', '/', $name));
                $full = $imageIndex['by_name'][strtolower($name)] ?? null;
                if (! $full || isset($seen[strtolower($name)])) {
                    continue;
                }
                $seen[strtolower($name)] = true;
                $files[] = ['path' => $full, 'name' => $name];
            }
        };

        $primary = trim((string) ($data['primary_image'] ?? ''));
        $others = trim((string) ($data['other_images'] ?? ''));
        if ($primary !== '') {
            $pushNamed($primary);
        }
        if ($others !== '') {
            $pushNamed($others);
        }

        if (! $files) {
            $explicit = trim((string) ($data['images'] ?? $data['image'] ?? ''));
            if ($explicit !== '') {
                $pushNamed($explicit);
            }
        }

        if (! $files) {
            $candidates = [];
            $sku = trim((string) ($data['sku'] ?? $product->sku ?? ''));
            $model = trim((string) ($data['model_article'] ?? $product->model_article ?? $product->name ?? ''));
            $colors = preg_split('/[,|;]+/', (string) ($data['color'] ?? $data['colors'] ?? '')) ?: [];

            if ($sku !== '') {
                $candidates[] = $this->normalizeImportImageKey($sku);
            }
            foreach ($colors as $color) {
                $color = trim((string) $color);
                if ($color === '' || $model === '') {
                    continue;
                }
                $candidates[] = $this->normalizeImportImageKey($model.'_'.$color);
                $candidates[] = $this->normalizeImportImageKey($model.'-'.$color);
            }
            if ($model !== '') {
                $candidates[] = $this->normalizeImportImageKey($model);
            }

            foreach (array_unique(array_filter($candidates)) as $key) {
                foreach ($imageIndex['by_key'][$key] ?? [] as $item) {
                    $lk = strtolower($item['name']);
                    if (isset($seen[$lk])) {
                        continue;
                    }
                    $seen[$lk] = true;
                    $files[] = ['path' => $item['path'], 'name' => $item['name']];
                }
                if ($files) {
                    break;
                }
            }
        }

        if (! $files) {
            return 0;
        }

        foreach ($product->images()->get() as $media) {
            Storage::disk('public')->delete($media->path);
            $media->delete();
        }

        $count = 0;
        $sort = 0;
        $primaryPath = null;
        foreach ($files as $file) {
            $path = $this->images->storeCompressedFromPath($file['path']);
            if (! $path) {
                continue;
            }
            $sort++;
            $isPrimary = $count === 0;
            ProductMedia::create([
                'product_id' => $product->id,
                'type' => 'image',
                'path' => $path,
                'original_name' => $file['name'],
                'sort_order' => $sort,
                'is_primary' => $isPrimary,
            ]);
            if ($isPrimary) {
                $primaryPath = $path;
            }
            $count++;
        }

        if ($primaryPath) {
            $product->update(['image' => $primaryPath]);
        }

        return $count;
    }

    private function importBool(string $value, bool $default): bool
    {
        $v = strtolower(trim($value));
        if ($v === '') {
            return $default;
        }

        return in_array($v, ['1', 'true', 'yes', 'y', 'active'], true);
    }

    /** Trim standard whitespace + Unicode NBSP / zero-width chars from CSV/Excel cells. */
    private function trimValue(string $value): string
    {
        return trim(preg_replace('/^[\s\x{00A0}\x{200B}\x{FEFF}]+|[\s\x{00A0}\x{200B}\x{FEFF}]+$/u', '', $value) ?? $value);
    }

    /** Clean a CSV cell; for list/map columns also trim every comma/pipe/semicolon-separated item. */
    private function cleanImportCell(string $value, string $key): string
    {
        $value = $this->trimValue($value);
        if ($value === '') {
            return '';
        }

        $listKeys = [
            'category', 'categories', 'brand', 'brands', 'gender', 'genders',
            'style', 'styles', 'color', 'colors', 'size', 'sizes',
            'primary_image', 'other_images', 'images', 'image',
        ];
        if (in_array($key, $listKeys, true)) {
            $parts = array_values(array_filter(
                array_map(fn ($p) => $this->trimValue((string) $p), preg_split('/[,;|]+/', $value) ?: []),
                fn ($p) => $p !== ''
            ));

            return implode(',', $parts);
        }

        $mapKeys = ['color_prices', 'color_price', 'color_images', 'color_image'];
        if (in_array($key, $mapKeys, true)) {
            $parts = [];
            foreach (preg_split('/[,;|]+/', $value) ?: [] as $part) {
                $part = $this->trimValue((string) $part);
                if ($part === '') {
                    continue;
                }
                if (preg_match('/^(.+?)\s*([:=])\s*(.+)$/', $part, $m)) {
                    $k = $this->trimValue($m[1]);
                    $v = $this->trimValue($m[3]);
                    if ($k !== '' && $v !== '') {
                        $parts[] = $k.':'.$v;
                    }
                } else {
                    $parts[] = $part;
                }
            }

            return implode(',', $parts);
        }

        return $value;
    }

    /** Parse "Black:899,White:850" or "Black=899" maps (keys lowercased). */
    private function parseNamedMap(string $raw): array
    {
        $raw = $this->trimValue($raw);
        if ($raw === '') {
            return [];
        }
        $map = [];
        foreach (preg_split('/[,;|]+/', $raw) ?: [] as $part) {
            $part = $this->trimValue((string) $part);
            if ($part === '') {
                continue;
            }
            if (! preg_match('/^(.+?)\s*[:=]\s*(.+)$/', $part, $m)) {
                continue;
            }
            $key = strtolower($this->trimValue($m[1]));
            $val = $this->trimValue($m[2]);
            if ($key !== '' && $val !== '') {
                $map[$key] = $val;
            }
        }

        return $map;
    }

    /**
     * Resolve a color image token from import folder / by-name / by-stem / by-key index.
     *
     * @param  array{by_key: array, by_name: array<string, string>, by_stem?: array<string, string>}  $imageIndex
     */
    private function resolveImportColorImagePath(string $token, array $imageIndex): ?string
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        $clean = basename(str_replace('\\', '/', $token));
        $lower = strtolower($clean);
        $stem = strtolower((string) pathinfo($clean, PATHINFO_FILENAME));

        $byName = $imageIndex['by_name'] ?? [];
        $byStem = $imageIndex['by_stem'] ?? [];
        $byKey = $imageIndex['by_key'] ?? [];

        $source = $byName[$lower] ?? $byStem[$lower] ?? $byStem[$stem] ?? null;

        if (! $source) {
            $normKey = $this->normalizeImportImageKey($stem !== '' ? $stem : $clean);
            if ($normKey !== '' && ! empty($byKey[$normKey][0]['path'])) {
                $source = $byKey[$normKey][0]['path'];
            }
        }

        if (! $source) {
            $folder = $this->importImagesFolder();
            foreach ([$clean, $token] as $name) {
                $try = $folder.DIRECTORY_SEPARATOR.$name;
                if (is_file($try)) {
                    $source = $try;
                    break;
                }
            }
        }

        if (! $source || ! is_file($source)) {
            return null;
        }

        return $this->images->storeCompressedFromPath($source);
    }

    /**
     * Auto-match a color image from import folder when color_images column is blank.
     * Supports: Model_Color, Model-Color, Model-Color-Size, Model_Color_Size (using name, slug, or code).
     *
     * @param  list<string>  $sizeNames
     * @param  array{by_key: array, by_name: array<string, string>, by_stem?: array<string, string>}  $imageIndex
     */
    private function autoMatchImportColorImage(string $article, Color $color, array $sizeNames, array $imageIndex): ?string
    {
        $article = trim($article);
        if ($article === '') {
            return null;
        }

        $colorTokens = array_values(array_unique(array_filter([
            trim((string) $color->name),
            trim((string) $color->slug),
            trim((string) ($color->code ?? '')),
        ])));
        if (! $colorTokens) {
            return null;
        }

        $candidates = [];
        foreach ($colorTokens as $ct) {
            foreach ($sizeNames as $sz) {
                $sz = trim((string) $sz);
                if ($sz === '') {
                    continue;
                }
                $candidates[] = $article.'-'.$ct.'-'.$sz;
                $candidates[] = $article.'_'.$ct.'_'.$sz;
            }
            $candidates[] = $article.'_'.$ct;
            $candidates[] = $article.'-'.$ct;
        }

        $byStem = $imageIndex['by_stem'] ?? [];
        $byKey = $imageIndex['by_key'] ?? [];

        foreach ($candidates as $cand) {
            $lower = strtolower($cand);
            $source = $byStem[$lower] ?? null;
            if (! $source) {
                $key = $this->normalizeImportImageKey($cand);
                if ($key !== '' && ! empty($byKey[$key][0]['path'])) {
                    $source = $byKey[$key][0]['path'];
                }
            }
            if ($source && is_file($source)) {
                return $this->images->storeCompressedFromPath($source);
            }
        }

        return null;
    }

    /**
     * Resolve CSV option values (IDs or names). Missing names are inserted.
     * Missing numeric IDs are logged and skipped.
     *
     * @param  list<string>  $notes
     * @return list<int>
     */
    private function resolveOptionIds(string $model, string $raw, string $label = 'Option', array &$notes = []): array
    {
        $names = preg_split('/[,|;\/]+/', $this->trimValue($raw)) ?: [];
        $ids = [];
        foreach ($names as $name) {
            $name = $this->trimValue((string) $name);
            if ($name === '') {
                continue;
            }

            $item = null;
            if (ctype_digit($name)) {
                $item = $model::query()->find((int) $name);
                if (! $item) {
                    $notes[] = "{$label} id {$name} not found (skipped).";
                    continue;
                }
                $ids[] = (int) $item->id;
                continue;
            }

            $slug = Str::slug($name);
            $item = $model::query()
                ->where(function ($q) use ($slug, $name) {
                    $q->where('slug', $slug)
                        ->orWhereRaw('LOWER(name) = ?', [strtolower($name)]);
                })
                ->first();

            if (! $item) {
                $item = $model::create([
                    'name' => $name,
                    'slug' => $slug ?: Str::slug($name.'-'.Str::random(3)),
                    'is_active' => true,
                    'sort_order' => 0,
                ]);
                $notes[] = "{$label} \"{$name}\" not found — inserted (id {$item->id}).";
            }

            $ids[] = (int) $item->id;
        }

        return array_values(array_unique($ids));
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'genders' => Gender::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'styles' => Style::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'brands' => Brand::where('is_active', true)->with('parent:id,name')->orderBy('name')->get(),
            'mainBrands' => Brand::where('is_active', true)->whereNull('parent_id')->orderBy('name')->get(['id', 'name']),
            'colors' => Color::where('is_active', true)->orderBy('name')->get(),
            'sizes' => Size::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'others' => OtherOption::where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function baseData(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'model_article' => 'required|string|max:180',
            'sku' => 'nullable|string|max:180|unique:products,sku,'.($product?->id ?? 'NULL'),
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:40',
            'video_url' => 'nullable|url|max:255',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'categories' => 'required|array|min:1',
            'categories.*' => 'integer|exists:categories,id',
            'genders' => 'nullable|array',
            'styles' => 'nullable|array',
            'brands' => 'nullable|array',
            'colors' => 'nullable|array',
            'unavailable_colors' => 'nullable|array',
            'unavailable_colors.*' => 'integer',
            'color_prices' => 'nullable|array',
            'color_prices.*' => 'nullable|numeric|min:0',
            'color_images' => 'nullable|array',
            'color_images.*' => 'nullable|image|max:5120',
            'remove_color_images' => 'nullable|array',
            'remove_color_images.*' => 'integer',
            'sizes' => 'nullable|array',
            'others' => 'nullable|array',
            'images.*' => 'nullable|image|max:5120',
            'video_file' => 'nullable|mimetypes:video/mp4,video/webm,video/quicktime|max:51200',
        ]);

        $data['model_article'] = $this->trimValue((string) $data['model_article']);
        $data['sku'] = isset($data['sku']) && $this->trimValue((string) $data['sku']) !== ''
            ? $this->trimValue((string) $data['sku'])
            : null;

        $sizeIds = collect($request->input('sizes', []))->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        $sizeNames = $sizeIds ? Size::whereIn('id', $sizeIds)->pluck('name')->all() : [];
        if (Product::findByArticleAndSizes($data['model_article'], $sizeNames, $product?->id)) {
            $sizeLabel = $sizeNames ? ' and size "'.implode(', ', $sizeNames).'"' : '';
            throw \Illuminate\Validation\ValidationException::withMessages([
                'model_article' => "Product with model_article \"{$data['model_article']}\"{$sizeLabel} already exists.",
            ]);
        }

        return [
            'model_article' => $data['model_article'],
            'name' => $data['model_article'],
            'sku' => $data['sku'],
            'description' => isset($data['description']) ? ($this->trimValue((string) $data['description']) ?: null) : null,
            'price' => $data['price'],
            'sale_price' => $data['sale_price'] ?? null,
            'unit' => trim((string) ($data['unit'] ?? 'Pairs')) ?: 'Pairs',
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

        $colorIds = collect($request->input('colors', []))->map(fn ($id) => (int) $id)->filter()->unique()->values();
        $unavailable = collect($request->input('unavailable_colors', []))->map(fn ($id) => (int) $id)->all();
        $removeImages = collect($request->input('remove_color_images', []))->map(fn ($id) => (int) $id)->all();
        $priceInput = $request->input('color_prices', []);
        $mainPrice = is_numeric($request->input('price'))
            ? (float) $request->input('price')
            : (float) ($product->price ?? 0);
        $existing = $product->colorOptions()->get()->keyBy('id');
        $colorSync = [];

        foreach ($colorIds as $colorId) {
            $prev = $existing->get($colorId);
            $rawPrice = is_array($priceInput) ? ($priceInput[$colorId] ?? $priceInput[(string) $colorId] ?? null) : null;
            $rawPrice = is_string($rawPrice) ? trim($rawPrice) : $rawPrice;
            // Blank → inherit main product price; specific value overrides.
            if ($rawPrice === '' || $rawPrice === null) {
                $price = $mainPrice;
            } elseif (is_numeric($rawPrice)) {
                $price = (float) $rawPrice;
            } else {
                $price = $prev?->pivot?->price ?? $mainPrice;
            }

            $imagePath = $prev?->pivot?->image_path;
            if (in_array($colorId, $removeImages, true)) {
                $imagePath = null;
            }

            $colorSync[$colorId] = [
                'is_available' => ! in_array($colorId, $unavailable, true),
                'price' => $price,
                'image_path' => $imagePath,
            ];
        }

        if ($request->hasFile('color_images')) {
            foreach ((array) $request->file('color_images') as $colorId => $file) {
                $colorId = (int) $colorId;
                if (! $file || ! isset($colorSync[$colorId])) {
                    continue;
                }
                $colorSync[$colorId]['image_path'] = $this->images->storeCompressed($file);
            }
        }

        $product->colorOptions()->sync($colorSync);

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
