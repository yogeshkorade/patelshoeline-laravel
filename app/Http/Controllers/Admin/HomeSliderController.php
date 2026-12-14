<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeSlider;
use App\Services\ImageCompressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HomeSliderController extends Controller
{
    public function __construct(private ImageCompressService $images) {}

    public function index()
    {
        $sliders = HomeSlider::query()->orderBy('sort_order')->orderByDesc('id')->get();

        return view('admin.sliders.index', compact('sliders'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:120',
            'subtitle' => 'nullable|string|max:180',
            'link_url' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:8192',
        ]);

        // Wide banner: keep sharp, still compress.
        $path = $this->images->storeCompressed($request->file('image'), 'sliders', 1800, 78);

        HomeSlider::create([
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
            'image_path' => $path,
        ]);

        return back()->with('success', 'Slider image added.');
    }

    public function update(Request $request, HomeSlider $slider)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:120',
            'subtitle' => 'nullable|string|max:180',
            'link_url' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
        ]);

        $slider->fill([
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->hasFile('image')) {
            $this->deleteImage($slider->image_path);
            $slider->image_path = $this->images->storeCompressed($request->file('image'), 'sliders', 1800, 78);
        }

        $slider->save();

        return back()->with('success', 'Slider updated.');
    }

    public function destroy(HomeSlider $slider)
    {
        $this->deleteImage($slider->image_path);
        $slider->delete();

        return back()->with('success', 'Slider deleted.');
    }

    public function move(HomeSlider $slider, string $direction)
    {
        $items = HomeSlider::query()->orderBy('sort_order')->orderBy('id')->get();
        $index = $items->search(fn ($item) => (int) $item->id === (int) $slider->id);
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
            foreach ($items as $i => $item) {
                $item->update(['sort_order' => $i + 1]);
            }
            $items = HomeSlider::query()->orderBy('sort_order')->orderBy('id')->get();
            $index = $items->search(fn ($item) => (int) $item->id === (int) $slider->id);
            $swapWith = $direction === 'up' ? $index - 1 : $index + 1;
            $current = $items[$index];
            $neighbor = $items[$swapWith];
            $currentOrder = (int) $current->sort_order;
            $neighborOrder = (int) $neighbor->sort_order;
        }

        $current->update(['sort_order' => $neighborOrder]);
        $neighbor->update(['sort_order' => $currentOrder]);

        return back()->with('success', 'Slider order updated.');
    }

    private function deleteImage(?string $path): void
    {
        $path = ltrim((string) $path, '/');
        if ($path === '') {
            return;
        }
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
