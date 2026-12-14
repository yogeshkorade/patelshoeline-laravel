<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ledger;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LedgerController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Ledger::query()
            ->with(['user:id,name,shop_name'])
            ->latest();

        if ($user->isAdmin()) {
            if ($request->filled('user_id')) {
                $query->where('user_id', (int) $request->user_id);
            }
        } else {
            $query->where(function ($q) use ($user) {
                $q->whereNull('user_id')->orWhere('user_id', $user->id);
            });
        }

        $ledgers = $query->paginate(min(50, max(1, (int) $request->get('per_page', 20))));

        $ledgers->getCollection()->transform(function (Ledger $ledger) {
            $ledger->setAttribute('file_url', $ledger->file_url);

            return $ledger;
        });

        return response()->json($ledgers);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'title' => 'required|string|max:180',
            'period_label' => 'nullable|string|max:120',
            'notes' => 'nullable|string',
            'file' => 'nullable|file|max:10240',
            'file_base64' => 'nullable|string',
            'file_name' => 'nullable|string|max:180',
            'file_mime' => 'nullable|string|max:80',
        ]);

        $path = null;
        if ($request->hasFile('file')) {
            $path = $this->storeUploadedFile($request->file('file'));
        } elseif (! empty($data['file_base64'])) {
            $path = $this->storeBase64File(
                (string) $data['file_base64'],
                (string) ($data['file_name'] ?? ''),
                (string) ($data['file_mime'] ?? '')
            );
        }

        if (! $path) {
            $this->failUpload('Please upload a ledger file (PDF or image).');
        }

        $ledger = Ledger::create([
            'user_id' => $data['user_id'] ?? null,
            'title' => $data['title'],
            'file_path' => $path,
            'period_label' => $data['period_label'] ?? null,
            'notes' => $data['notes'] ?? null,
            'uploaded_by' => $request->user()->id,
        ]);

        $ledger->setAttribute('file_url', $ledger->file_url);

        return response()->json([
            'message' => 'Ledger uploaded.',
            'data' => $ledger->load('user'),
        ], 201);
    }

    public function show(Request $request, Ledger $ledger)
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            $allowed = $ledger->user_id === null || (int) $ledger->user_id === (int) $user->id;
            abort_unless($allowed, 403);
        }

        $ledger->load('user');
        $ledger->setAttribute('file_url', $ledger->file_url);

        return response()->json(['data' => $ledger]);
    }

    public function update(Request $request, Ledger $ledger)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'title' => 'required|string|max:180',
            'period_label' => 'nullable|string|max:120',
            'notes' => 'nullable|string',
            'file' => 'nullable|file|max:10240',
            'file_base64' => 'nullable|string',
            'file_name' => 'nullable|string|max:180',
            'file_mime' => 'nullable|string|max:80',
        ]);

        $path = null;
        if ($request->hasFile('file')) {
            $path = $this->storeUploadedFile($request->file('file'));
        } elseif (! empty($data['file_base64'])) {
            $path = $this->storeBase64File(
                (string) $data['file_base64'],
                (string) ($data['file_name'] ?? ''),
                (string) ($data['file_mime'] ?? '')
            );
        }

        if ($path) {
            if ($ledger->file_path) {
                Storage::disk('public')->delete($ledger->file_path);
            }
            $ledger->file_path = $path;
        }

        $ledger->fill([
            'user_id' => array_key_exists('user_id', $data) ? ($data['user_id'] ?? null) : $ledger->user_id,
            'title' => $data['title'],
            'period_label' => $data['period_label'] ?? null,
            'notes' => $data['notes'] ?? null,
            'uploaded_by' => $request->user()->id,
        ])->save();

        $ledger->setAttribute('file_url', $ledger->file_url);

        return response()->json([
            'message' => 'Ledger updated.',
            'data' => $ledger->fresh()->load('user'),
        ]);
    }

    public function destroy(Request $request, Ledger $ledger)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        if ($ledger->file_path) {
            Storage::disk('public')->delete($ledger->file_path);
        }
        $ledger->delete();

        return response()->json(['message' => 'Ledger deleted.']);
    }

    private function storeUploadedFile($file): string
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $mime = strtolower((string) $file->getMimeType());
        $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
        $allowedMime = [
            'application/pdf',
            'image/jpeg',
            'image/jpg',
            'image/png',
            'image/webp',
            'application/octet-stream',
        ];

        if ($ext && ! in_array($ext, $allowedExt, true)) {
            $this->failUpload('Only PDF or image ledgers are allowed.');
        }
        if ($mime && ! in_array($mime, $allowedMime, true) && ! str_starts_with($mime, 'image/')) {
            $this->failUpload('Only PDF or image ledgers are allowed.');
        }
        if (! $ext) {
            $ext = match (true) {
                str_contains($mime, 'pdf') => 'pdf',
                str_contains($mime, 'png') => 'png',
                str_contains($mime, 'webp') => 'webp',
                default => 'jpg',
            };
        }

        $path = 'ledgers/'.Str::uuid()->toString().'.'.$ext;
        Storage::disk('public')->put($path, file_get_contents($file->getRealPath()));

        return $path;
    }

    private function storeBase64File(string $base64, string $fileName = '', string $mime = ''): string
    {
        $raw = preg_replace('#^data:[^;]+;base64,#', '', trim($base64)) ?? '';
        $raw = preg_replace('/\s+/', '', $raw) ?? '';
        $binary = base64_decode($raw, true);
        if ($binary === false || $binary === '') {
            $this->failUpload('Invalid ledger file data.');
        }

        if (strlen($binary) > 10 * 1024 * 1024) {
            $this->failUpload('Ledger file is too large (max 10MB).');
        }

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $mime = strtolower($mime);
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = match (true) {
                str_contains($mime, 'pdf') => 'pdf',
                str_contains($mime, 'png') => 'png',
                str_contains($mime, 'webp') => 'webp',
                default => 'jpg',
            };
        }

        $ok = str_starts_with($binary, '%PDF')
            || str_starts_with($binary, "\xFF\xD8\xFF")
            || str_starts_with($binary, "\x89PNG")
            || str_starts_with($binary, 'RIFF')
            || str_contains($mime, 'pdf')
            || str_starts_with($mime, 'image/');
        if (! $ok) {
            $this->failUpload('Only PDF or image ledgers are allowed.');
        }

        $path = 'ledgers/'.Str::uuid()->toString().'.'.$ext;
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    private function failUpload(string $message): void
    {
        throw new HttpResponseException(response()->json(['message' => $message], 422));
    }
}
