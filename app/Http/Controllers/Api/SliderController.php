<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HomeSlider;
use App\Support\MediaUrl;

class SliderController extends Controller
{
    public function index()
    {
        $sliders = HomeSlider::active()->get()->map(function (HomeSlider $slider) {
            $image = MediaUrl::to($slider->image_path);

            return [
                'id' => $slider->id,
                'title' => $slider->title,
                'subtitle' => $slider->subtitle,
                'image' => $image,
                'image_path' => $slider->image_path,
                'link_url' => $slider->link_url,
                'sort_order' => $slider->sort_order,
            ];
        })->values();

        return response()->json(['data' => $sliders]);
    }
}
