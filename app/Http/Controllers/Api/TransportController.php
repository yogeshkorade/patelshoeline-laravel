<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transport;
use Illuminate\Http\Request;

class TransportController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->canManageOrderOps(), 403);

        $query = Transport::query()->latest();

        if ($request->boolean('active_only', false)) {
            $query->active();
        }

        if ($request->filled('q')) {
            $term = '%'.trim((string) $request->q).'%';
            $query->where(function ($w) use ($term) {
                $w->where('name', 'like', $term)
                    ->orWhere('contact', 'like', $term)
                    ->orWhere('address', 'like', $term)
                    ->orWhere('vehicle_number', 'like', $term)
                    ->orWhere('driver_name', 'like', $term)
                    ->orWhere('driver_phone', 'like', $term);
            });
        }

        $rows = $query->paginate(min(100, max(1, (int) $request->get('per_page', 50))));

        return response()->json($rows);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->canManageOrderOps(), 403);

        $data = $this->validated($request);
        $transport = Transport::create($data);

        return response()->json([
            'message' => 'Transport added.',
            'data' => $transport,
        ], 201);
    }

    public function show(Request $request, Transport $transport)
    {
        abort_unless($request->user()?->canManageOrderOps(), 403);

        return response()->json(['data' => $transport]);
    }

    public function update(Request $request, Transport $transport)
    {
        abort_unless($request->user()?->canManageOrderOps(), 403);

        $data = $this->validated($request, $transport);
        $transport->fill($data)->save();

        return response()->json([
            'message' => 'Transport updated.',
            'data' => $transport->fresh(),
        ]);
    }

    public function destroy(Request $request, Transport $transport)
    {
        abort_unless($request->user()?->canManageOrderOps(), 403);

        $transport->delete();

        return response()->json(['message' => 'Transport deleted.']);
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

        if (! array_key_exists('is_active', $data)) {
            $data['is_active'] = $existing?->is_active ?? true;
        }

        return $data;
    }
}
