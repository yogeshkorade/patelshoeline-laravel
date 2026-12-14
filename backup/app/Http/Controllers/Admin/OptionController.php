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
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OptionController extends Controller
{
    private array $map = [
        'categories' => ['model' => Category::class, 'label' => 'Category', 'fields' => ['type', 'description']],
        'genders' => ['model' => Gender::class, 'label' => 'Gender', 'fields' => []],
        'styles' => ['model' => Style::class, 'label' => 'Style', 'fields' => []],
        'brands' => ['model' => Brand::class, 'label' => 'Brand / Company', 'fields' => []],
        'colors' => ['model' => Color::class, 'label' => 'Color', 'fields' => ['code']],
        'sizes' => ['model' => Size::class, 'label' => 'Size', 'fields' => ['code']],
        'others' => ['model' => OtherOption::class, 'label' => 'Other', 'fields' => ['code']],
    ];

    public function index(string $type)
    {
        $cfg = $this->config($type);
        $items = $cfg['model']::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.options.index', [
            'type' => $type,
            'label' => $cfg['label'],
            'fields' => $cfg['fields'],
            'items' => $items,
        ]);
    }

    public function store(Request $request, string $type)
    {
        $cfg = $this->config($type);
        $data = $this->validated($request, $type);
        $cfg['model']::create($data);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'items' => $cfg['model']::orderBy('name')->get(['id', 'name', 'code'])]);
        }

        return back()->with('success', $cfg['label'].' added.');
    }

    public function update(Request $request, string $type, int $id)
    {
        $cfg = $this->config($type);
        $item = $cfg['model']::findOrFail($id);
        $item->update($this->validated($request, $type, $id));

        return back()->with('success', $cfg['label'].' updated.');
    }

    public function destroy(string $type, int $id)
    {
        $cfg = $this->config($type);
        $cfg['model']::findOrFail($id)->delete();

        return back()->with('success', $cfg['label'].' deleted.');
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
        $request->validate(['name' => 'required|string|max:120']);
        $name = trim($request->name);

        $item = $cfg['model']::firstOrCreate(
            ['slug' => Str::slug($name)],
            [
                'name' => $name,
                'code' => $request->code,
                'is_active' => true,
                'sort_order' => 0,
            ]
        );

        return response()->json([
            'ok' => true,
            'item' => ['id' => $item->id, 'name' => $item->name, 'code' => $item->code ?? null],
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
        $table = (new $cfg['model'])->getTable();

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

        $data = $request->validate($rules);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['slug'] = Str::slug($data['name']);

        $exists = $cfg['model']::where('slug', $data['slug'])
            ->when($id, fn ($q) => $q->where('id', '!=', $id))
            ->exists();
        if ($exists) {
            $data['slug'] .= '-'.Str::lower(Str::random(3));
        }

        return $data;
    }
}
