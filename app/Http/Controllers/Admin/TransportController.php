<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transport;
use Illuminate\Http\Request;

class TransportController extends Controller
{
    public function index(Request $request)
    {
        $transports = Transport::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.trim((string) $request->q).'%';
                $q->where(function ($w) use ($term) {
                    $w->where('name', 'like', $term)
                        ->orWhere('contact', 'like', $term)
                        ->orWhere('vehicle_number', 'like', $term)
                        ->orWhere('driver_name', 'like', $term)
                        ->orWhere('driver_phone', 'like', $term);
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.transports.index', compact('transports'));
    }

    public function create()
    {
        return view('admin.transports.form', [
            'transport' => new Transport(['is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        Transport::create($data);

        return redirect()->route('admin.transports.index')->with('success', 'Transport added.');
    }

    public function edit(Transport $transport)
    {
        return view('admin.transports.form', compact('transport'));
    }

    public function update(Request $request, Transport $transport)
    {
        $data = $this->validated($request, $transport);
        $transport->fill($data)->save();

        return redirect()->route('admin.transports.index')->with('success', 'Transport updated.');
    }

    public function destroy(Transport $transport)
    {
        $transport->delete();

        return redirect()->route('admin.transports.index')->with('success', 'Transport deleted.');
    }

    private function validated(Request $request, ?Transport $existing = null): array
    {
        $unique = 'unique:transports,name';
        if ($existing) {
            $unique .= ','.$existing->id;
        }

        $data = $request->validate([
            'name' => 'required|string|max:160|'.$unique,
            'contact' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:500',
            'vehicle_number' => 'nullable|string|max:40',
            'driver_name' => 'nullable|string|max:120',
            'driver_phone' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
