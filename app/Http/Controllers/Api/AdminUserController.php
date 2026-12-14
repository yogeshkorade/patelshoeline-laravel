<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->canManageUsers(), 403);

        $q = trim((string) $request->get('q', ''));
        $role = trim((string) $request->get('role', ''));
        $perPage = min(50, max(1, (int) $request->get('per_page', 30)));

        $users = User::query()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($w) use ($like) {
                    $w->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('shop_name', 'like', $like);
                });
            })
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'data' => $users->items(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->canManageUsers(), 403);
        $payload = $this->validated($request);
        $user = User::create($payload);

        return response()->json([
            'message' => 'User created.',
            'data' => $user,
        ], 201);
    }

    public function update(Request $request, User $user)
    {
        abort_unless($request->user()?->canManageUsers(), 403);
        $this->guardTarget($request->user(), $user);
        $payload = $this->validated($request, $user);
        $user->fill($payload)->save();

        return response()->json([
            'message' => 'User updated.',
            'data' => $user->fresh(),
        ]);
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($request->user()?->canManageUsers(), 403);
        $this->guardTarget($request->user(), $user);
        if ((int) $user->id === (int) $request->user()->id) {
            abort(422, 'You cannot delete your own account.');
        }
        $user->delete();

        return response()->json(['message' => 'User deleted.']);
    }

    private function guardTarget(User $actor, User $target): void
    {
        if ($target->role === 'super_admin' && $actor->role !== 'super_admin') {
            abort(403);
        }
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $staffRoles = ['admin', 'sub_admin', 'sales_executive'];
        if ($request->user()?->role === 'super_admin') {
            $staffRoles[] = 'super_admin';
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in(array_merge(['customer'], $staffRoles))],
            'user_type' => 'nullable|in:individual,shop',
            'shop_name' => 'nullable|string|max:160',
            'gst_number' => 'nullable|string|max:40',
            'city' => 'nullable|string|max:80',
            'state' => 'nullable|string|max:80',
            'address' => 'nullable|string',
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(6)],
            'is_active' => 'nullable|boolean',
        ]);

        $role = $data['role'];
        $isCustomer = $role === 'customer';
        $userType = $isCustomer ? ($data['user_type'] ?? 'shop') : 'individual';

        if ($isCustomer && $userType === 'shop' && empty($data['shop_name'])) {
            $request->validate(['shop_name' => 'required|string|max:160']);
            $data['shop_name'] = $request->input('shop_name');
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $role,
            'user_type' => $userType,
            'shop_name' => $isCustomer && $userType === 'shop' ? ($data['shop_name'] ?? null) : null,
            'gst_number' => $isCustomer ? ($data['gst_number'] ?? null) : null,
            'city' => $data['city'] ?? null,
            'state' => $data['state'] ?? null,
            'address' => $data['address'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : ($user?->is_active ?? true),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        return $payload;
    }
}
