<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Invoice::query()
            ->with(['order:id,order_number,shop_name,customer_name', 'user:id,name,shop_name'])
            ->latest();

        if ($user->canManageOrderOps()) {
            if ($request->filled('user_id')) {
                $query->where('user_id', (int) $request->user_id);
            }
        } else {
            // Retailers only see invoices that have an uploaded file.
            $query->where('user_id', $user->id)->whereNotNull('file_path')->where('file_path', '!=', '');
        }

        if ($request->filled('order_id')) {
            $query->where('order_id', (int) $request->order_id);
        }

        $invoices = $query->paginate(min(50, max(1, (int) $request->get('per_page', 20))));

        $invoices->getCollection()->transform(function (Invoice $invoice) {
            $invoice->setAttribute('file_url', $invoice->file_url);

            return $invoice;
        });

        return response()->json($invoices);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->canManageOrderOps(), 403);

        $data = $request->validate([
            'order_id' => 'nullable|exists:orders,id',
            'user_id' => 'nullable|exists:users,id',
            'invoice_number' => 'nullable|string|max:80|unique:invoices,invoice_number',
            'title' => 'nullable|string|max:180',
            'amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'invoice_date' => 'nullable|date',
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

        if (empty($data['order_id']) && empty($data['user_id']) && ! $path) {
            return response()->json(['message' => 'Provide order, shop, or invoice file.'], 422);
        }

        $userId = $data['user_id'] ?? null;
        if (! $userId && ! empty($data['order_id'])) {
            $userId = Order::where('id', $data['order_id'])->value('user_id');
        }

        $invoice = Invoice::create([
            'user_id' => $userId,
            'order_id' => $data['order_id'] ?? null,
            'invoice_number' => $data['invoice_number'] ?? ('INV-'.strtoupper(Str::random(8))),
            'title' => $data['title'] ?? null,
            'amount' => $data['amount'] ?? null,
            'file_path' => $path,
            'notes' => $data['notes'] ?? null,
            'invoice_date' => $data['invoice_date'] ?? now()->toDateString(),
        ]);

        $invoice->setAttribute('file_url', $invoice->file_url);

        return response()->json([
            'message' => 'Invoice uploaded.',
            'data' => $invoice->load(['order', 'user']),
        ], 201);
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
            $this->failUpload('Only PDF or image invoices are allowed.');
        }
        if ($mime && ! in_array($mime, $allowedMime, true) && ! str_starts_with($mime, 'image/')) {
            $this->failUpload('Only PDF or image invoices are allowed.');
        }
        if (! $ext) {
            $ext = match (true) {
                str_contains($mime, 'pdf') => 'pdf',
                str_contains($mime, 'png') => 'png',
                str_contains($mime, 'webp') => 'webp',
                default => 'jpg',
            };
        }

        $path = 'invoices/'.Str::uuid()->toString().'.'.$ext;
        Storage::disk('public')->put($path, file_get_contents($file->getRealPath()));

        return $path;
    }

    private function storeBase64File(string $base64, string $fileName = '', string $mime = ''): string
    {
        $raw = preg_replace('#^data:[^;]+;base64,#', '', trim($base64)) ?? '';
        $raw = preg_replace('/\s+/', '', $raw) ?? '';
        $binary = base64_decode($raw, true);
        if ($binary === false || $binary === '') {
            $this->failUpload('Invalid invoice file data.');
        }

        if (strlen($binary) > 10 * 1024 * 1024) {
            $this->failUpload('Invoice file is too large (max 10MB).');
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
            $this->failUpload('Only PDF or image invoices are allowed.');
        }

        $path = 'invoices/'.Str::uuid()->toString().'.'.$ext;
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    private function failUpload(string $message): void
    {
        throw new HttpResponseException(response()->json(['message' => $message], 422));
    }

    public function show(Request $request, Invoice $invoice)
    {
        $user = $request->user();
        if (! $user->canManageOrderOps() && (int) $invoice->user_id !== (int) $user->id) {
            abort(403);
        }
        if (! $user->canManageOrderOps() && blank($invoice->file_path)) {
            abort(404);
        }

        $invoice->load(['order', 'user']);
        $invoice->setAttribute('file_url', $invoice->file_url);

        return response()->json(['data' => $invoice]);
    }

    public function destroy(Request $request, Invoice $invoice)
    {
        abort_unless($request->user()?->canManageOrderOps(), 403);

        if ($invoice->file_path) {
            Storage::disk('public')->delete($invoice->file_path);
        }
        $invoice->delete();

        return response()->json(['message' => 'Invoice deleted.']);
    }
}
