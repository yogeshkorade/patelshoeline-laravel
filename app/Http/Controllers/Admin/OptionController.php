<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Gender;
use App\Models\OtherOption;
use App\Models\Size;
use App\Models\Style;
use App\Services\ImageCompressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class OptionController extends Controller
{
    public function __construct(private ImageCompressService $images) {}

    private array $map = [
        'categories' => ['model' => Category::class, 'label' => 'Category', 'fields' => ['type', 'description']],
        'genders' => ['model' => Gender::class, 'label' => 'Gender', 'fields' => []],
        'styles' => ['model' => Style::class, 'label' => 'Style', 'fields' => []],
        'brands' => ['model' => Brand::class, 'label' => 'Brand / Company', 'fields' => []],
        'colors' => ['model' => Color::class, 'label' => 'Color', 'fields' => ['code']],
        'sizes' => ['model' => Size::class, 'label' => 'Size / Size group', 'fields' => ['code']],
        'others' => ['model' => OtherOption::class, 'label' => 'Other', 'fields' => ['code']],
    ];

    public function index(string $type)
    {
        $cfg = $this->config($type);
        $query = $cfg['model']::query()->orderBy('sort_order')->orderBy('name');
        if ($type === 'brands') {
            $query->with(['parent:id,name,logo_path', 'children:id,name,parent_id,logo_path,is_active,sort_order']);
        }
        $items = $query->get();
        $mainBrands = $type === 'brands'
            ? Brand::query()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('admin.options.index', [
            'type' => $type,
            'label' => $cfg['label'],
            'fields' => $cfg['fields'],
            'items' => $items,
            'mainBrands' => $mainBrands,
        ]);
    }

    public function store(Request $request, string $type)
    {
        $cfg = $this->config($type);

        // Size group / range: e.g. from=5 to=9 → name "5-9"
        if ($type === 'sizes' && ($request->filled('from_size') || $request->filled('to_size') || $request->boolean('as_group'))) {
            $data = $this->validatedSizeGroup($request);
            $cfg['model']::firstOrCreate(
                ['slug' => $data['slug']],
                $data
            );

            if ($request->wantsJson()) {
                return response()->json(['ok' => true, 'items' => $cfg['model']::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'code'])]);
            }

            return back()->with('success', 'Size group "'.$data['name'].'" saved.');
        }

        $data = $this->validated($request, $type);
        if ($type === 'brands' && $request->hasFile('logo')) {
            $data['logo_path'] = $this->images->storeCompressed($request->file('logo'), 'brands', 800, 80);
        }
        $cfg['model']::create($data);
        $this->bustCatalogCache($type);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'items' => $cfg['model']::orderBy('name')->get(['id', 'name', 'code'])]);
        }

        return back()->with('success', $cfg['label'].' added.');
    }

    public function update(Request $request, string $type, int $id)
    {
        $cfg = $this->config($type);
        $item = $cfg['model']::findOrFail($id);
        $data = $this->validated($request, $type, $id);

        if ($type === 'brands' && $request->hasFile('logo')) {
            $this->deleteBrandLogo($item->logo_path ?? null);
            $data['logo_path'] = $this->images->storeCompressed($request->file('logo'), 'brands', 800, 80);
        }

        $item->update($data);
        $this->bustCatalogCache($type);

        return back()->with('success', $cfg['label'].' updated.');
    }

    public function destroy(string $type, int $id)
    {
        $cfg = $this->config($type);

        try {
            DB::transaction(function () use ($cfg, $type, $id) {
                $item = $cfg['model']::query()->findOrFail($id);
                $this->detachOptionLinks($type, $id);

                if ($type === 'brands') {
                    $this->deleteBrandLogo($item->logo_path ?? null);
                    Brand::where('parent_id', $item->id)->update(['parent_id' => null]);
                }

                if ($type === 'categories') {
                    $inUse = DB::table('products')->where('category_id', $id)->exists();
                    if ($inUse) {
                        throw new \RuntimeException('This category is assigned as a product primary category. Reassign those products first.');
                    }
                }

                $item->delete();
            });
        } catch (Throwable $e) {
            report($e);
            $message = $e instanceof \RuntimeException
                ? $e->getMessage()
                : ('Could not delete '.$cfg['label'].'. '.(
                    str_contains(strtolower($e->getMessage()), 'too many connections')
                        ? 'Database is busy (too many connections). Retry in a minute, or set SESSION_DRIVER=file and CACHE_STORE=file on the server.'
                        : 'It may still be linked to products, or the database is busy. Try again.'
                ));

            return back()->with('error', $message);
        }

        $this->bustCatalogCache($type);

        return back()->with('success', $cfg['label'].' deleted.');
    }

    /** Remove pivot links so option delete works even without ON DELETE CASCADE. */
    private function detachOptionLinks(string $type, int $id): void
    {
        $map = [
            'brands' => ['product_brand', 'brand_id'],
            'categories' => ['product_category', 'category_id'],
            'genders' => ['product_gender', 'gender_id'],
            'styles' => ['product_style', 'style_id'],
            'colors' => ['product_color', 'color_id'],
            'sizes' => ['product_size', 'size_id'],
            'others' => ['product_other_option', 'other_option_id'],
        ];

        if (! isset($map[$type])) {
            return;
        }

        [$table, $column] = $map[$type];
        if (Schema::hasTable($table)) {
            DB::table($table)->where($column, $id)->delete();
        }
    }

    public function move(string $type, int $id, string $direction)
    {
        $cfg = $this->config($type);
        $items = $cfg['model']::query()->orderBy('sort_order')->orderBy('name')->orderBy('id')->get();
        $index = $items->search(fn ($item) => (int) $item->id === $id);
        abort_if($index === false, 404);

        $swapWith = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapWith < 0 || $swapWith >= $items->count()) {
            return back();
        }

        $current = $items[$index];
        $neighbor = $items[$swapWith];
        $currentOrder = (int) $current->sort_order;
        $neighborOrder = (int) $neighbor->sort_order;

        if ($currentOrder === $neighborOrder) {
            // Normalize sequential order then swap positions
            foreach ($items as $i => $item) {
                $item->update(['sort_order' => $i + 1]);
            }
            $items = $cfg['model']::query()->orderBy('sort_order')->orderBy('name')->orderBy('id')->get();
            $index = $items->search(fn ($item) => (int) $item->id === $id);
            $swapWith = $direction === 'up' ? $index - 1 : $index + 1;
            $current = $items[$index];
            $neighbor = $items[$swapWith];
            $currentOrder = (int) $current->sort_order;
            $neighborOrder = (int) $neighbor->sort_order;
        }

        $current->update(['sort_order' => $neighborOrder]);
        $neighbor->update(['sort_order' => $currentOrder]);

        return back()->with('success', $cfg['label'].' order updated.');
    }

    public function quickAdd(Request $request, string $type)
    {
        $cfg = $this->config($type);
        $rules = ['name' => 'required|string|max:120'];
        if ($type === 'brands') {
            $rules['parent_id'] = 'nullable|integer|exists:brands,id';
            $rules['brand_kind'] = 'nullable|in:main,sub';
        }
        $request->validate($rules);
        $name = trim($request->name);

        $attrs = [
            'name' => $name,
            'code' => $request->code,
            'is_active' => true,
            'sort_order' => 0,
        ];

        if ($type === 'brands') {
            $parentId = null;
            $kind = $request->input('brand_kind', 'main');
            if ($kind === 'sub' && $request->filled('parent_id')) {
                $candidate = (int) $request->input('parent_id');
                if (Brand::where('id', $candidate)->whereNull('parent_id')->exists()) {
                    $parentId = $candidate;
                }
            }
            if ($kind === 'sub' && ! $parentId) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Select a main brand for the sub brand.',
                ], 422);
            }
            $attrs['parent_id'] = $parentId;
        }

        $item = $cfg['model']::firstOrCreate(
            ['slug' => Str::slug($name)],
            $attrs
        );

        // If brand already existed, still allow attaching parent when creating as sub and current has none.
        if ($type === 'brands' && isset($attrs['parent_id']) && blank($item->parent_id) && $attrs['parent_id']) {
            $item->parent_id = $attrs['parent_id'];
            $item->save();
        }

        if ($type === 'brands') {
            $item->load('parent:id,name');
            $this->bustCatalogCache('brands');
        }

        $label = $item->name;
        if ($type === 'brands' && $item->parent) {
            $label = $item->parent->name.' › '.$item->name;
        }

        return response()->json([
            'ok' => true,
            'item' => [
                'id' => $item->id,
                'name' => $item->name,
                'label' => $label,
                'parent_id' => $item->parent_id ?? null,
                'code' => $item->code ?? null,
            ],
        ]);
    }

    private function config(string $type): array
    {
        abort_unless(isset($this->map[$type]), 404);

        return $this->map[$type];
    }

    private function validated(Request $request, string $type, ?int $id = null): array
    {
        $cfg = $this->config($type);

        $rules = [
            'name' => 'required|string|max:120',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];

        if (in_array('code', $cfg['fields'], true)) {
            $rules['code'] = 'nullable|string|max:40';
        }
        if (in_array('type', $cfg['fields'], true)) {
            $rules['type'] = 'nullable|string|max:60';
        }
        if (in_array('description', $cfg['fields'], true)) {
            $rules['description'] = 'nullable|string';
        }
        if ($type === 'brands') {
            $rules['parent_id'] = 'nullable|integer|exists:brands,id';
            $rules['logo'] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096';
        }

        $data = $request->validate($rules);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['slug'] = $this->uniqueSlug($cfg['model'], $data['name'], $id);

        if ($type === 'brands') {
            $parentId = $request->filled('parent_id') ? (int) $request->input('parent_id') : null;
            if ($parentId && $id && $parentId === $id) {
                $parentId = null;
            }
            // Only main brands (no parent) can be parents.
            if ($parentId) {
                $parentIsMain = Brand::where('id', $parentId)->whereNull('parent_id')->exists();
                if (! $parentIsMain) {
                    $parentId = null;
                }
            }
            $data['parent_id'] = $parentId;
            unset($data['logo']);
        }

        return $data;
    }

    private function deleteBrandLogo(?string $path): void
    {
        if (! $path) {
            return;
        }
        $path = ltrim($path, '/');
        if (is_file(public_path('uploads/'.$path))) {
            @unlink(public_path('uploads/'.$path));
        }
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function bustCatalogCache(string $type): void
    {
        if ($type !== 'brands') {
            return;
        }
        Cache::forget('api.catalog.options.v3');
        Cache::forget('api.catalog.options.v2');
    }

    private function validatedSizeGroup(Request $request): array
    {
        $data = $request->validate([
            'from_size' => 'nullable|string|max:40',
            'to_size' => 'nullable|string|max:40',
            'group_name' => 'nullable|string|max:120',
            'name' => 'nullable|string|max:120',
            'code' => 'nullable|string|max:40',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $from = trim((string) ($data['from_size'] ?? ''));
        $to = trim((string) ($data['to_size'] ?? ''));
        $name = trim((string) ($data['group_name'] ?? $data['name'] ?? ''));

        if ($name === '' && $from !== '' && $to !== '') {
            $name = $from.'-'.$to;
        } elseif ($name === '' && $from !== '') {
            $name = $from;
        }

        if ($name === '') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'from_size' => 'Enter From / To, or a custom size group name.',
            ]);
        }

        // Normalize common range formats: 5 – 9, 5 to 9 → 5-9
        $name = preg_replace('/\s*(?:–|—|to|-)\s*/i', '-', $name) ?: $name;
        $name = preg_replace('/\s+/', ' ', trim($name)) ?: $name;

        return [
            'name' => $name,
            'code' => $data['code'] ?? ('GRP-'.$name),
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
            'slug' => $this->uniqueSlug(Size::class, $name),
        ];
    }

    private function uniqueSlug(string $model, string $name, ?int $id = null): string
    {
        $slug = Str::slug($name);
        if ($slug === '') {
            $slug = 'size-'.Str::lower(Str::random(4));
        }

        $exists = $model::where('slug', $slug)
            ->when($id, fn ($q) => $q->where('id', '!=', $id))
            ->exists();
        if ($exists) {
            $slug .= '-'.Str::lower(Str::random(3));
        }

        return $slug;
    }
}
