<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ledger;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LedgerController extends Controller
{
    public function index(Request $request)
    {
        $ledgers = Ledger::with(['user:id,name,shop_name'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(function ($w) use ($term) {
                    $w->where('title', 'like', $term)
                        ->orWhere('period_label', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('shop_name', 'like', $term)->orWhere('name', 'like', $term));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.ledgers.index', compact('ledgers'));
    }

    public function create()
    {
        $shops = User::where('role', 'customer')->where('user_type', 'shop')->orderBy('shop_name')->get(['id', 'name', 'shop_name']);

        return view('admin.ledgers.create', compact('shops'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'title' => 'required|string|max:180',
            'period_label' => 'nullable|string|max:120',
            'notes' => 'nullable|string',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp,xlsx,xls,csv|max:15360',
        ]);

        $path = $request->file('file')->store('ledgers', 'public');

        Ledger::create([
            'user_id' => $data['user_id'] ?: null,
            'title' => $data['title'],
            'file_path' => $path,
            'period_label' => $data['period_label'] ?? null,
            'notes' => $data['notes'] ?? null,
            'uploaded_by' => auth()->id(),
        ]);

        return redirect()->route('admin.ledgers.index')->with('success', 'Ledger uploaded.');
    }

    public function destroy(Ledger $ledger)
    {
        if ($ledger->file_path) {
            Storage::disk('public')->delete($ledger->file_path);
        }
        $ledger->delete();

        return redirect()->route('admin.ledgers.index')->with('success', 'Ledger deleted.');
    }
}
