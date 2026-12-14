<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()->canManageUsers(), 403);

        $tab = $request->get('tab', 'customers') === 'staff' ? 'staff' : 'customers';

        $customers = User::where('role', 'customer')->latest()->get();
        $staff = User::whereIn('role', User::STAFF_ROLES)->latest()->get();

        return view('admin.users.index', compact('customers', 'staff', 'tab'));
    }

    public function create(Request $request)
    {
        abort_unless(Auth::user()->canManageUsers(), 403);

        $kind = $request->get('kind') === 'staff' ? 'staff' : 'customer';

        return view('admin.users.form', [
            'user' => new User([
                'user_type' => 'shop',
                'is_active' => true,
                'role' => $kind === 'staff' ? 'sales_executive' : 'customer',
            ]),
            'kind' => $kind,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->canManageUsers(), 403);
        $password = (string) $request->input('password');
        $user = User::create($this->validated($request));

        $tab = $request->input('role') === 'customer' ? 'customers' : 'staff';

        return redirect()->route('admin.users.index', ['tab' => $tab])
            ->with('success', 'User created.')
            ->with('shop_login', [
                'name' => $user->name,
                'username' => $user->email,
                'password' => $password,
            ]);
    }

    public function edit(User $user)
    {
        abort_unless(Auth::user()->canManageUsers(), 403);

        $kind = $user->role === 'customer' ? 'customer' : 'staff';

        return view('admin.users.form', compact('user', 'kind'));
    }

    public function update(Request $request, User $user)
    {
        abort_unless(Auth::user()->canManageUsers(), 403);
        abort_if($user->id === Auth::id() && $request->input('role') !== $user->role, 422, 'You cannot change your own role.');

        $user->update($this->validated($request, $user));

        $tab = $user->role === 'customer' ? 'customers' : 'staff';

        return redirect()->route('admin.users.index', ['tab' => $tab])->with('success', 'User updated.');
    }

    public function toggleActive(User $user)
    {
        abort_unless(Auth::user()->canManageUsers(), 403);
        abort_if($user->id === Auth::id(), 422, 'You cannot change your own status.');

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active ? 'User activated.' : 'User deactivated.');
    }

    public function destroy(User $user)
    {
        abort_unless(Auth::user()->canManageUsers(), 403);
        abort_if($user->id === Auth::id(), 422, 'You cannot delete your own account.');

        $tab = $user->role === 'customer' ? 'customers' : 'staff';
        $user->delete();

        return redirect()->route('admin.users.index', ['tab' => $tab])->with('success', 'User deleted.');
    }

    /**
     * Sales executive / admin: create a shop customer and continue to place order.
     */
    public function quickCreateShop(Request $request)
    {
        abort_unless(Auth::user()->canCreateShopUsers(), 403);

        $data = $request->validate([
            'user_type' => 'required|in:individual,shop',
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            'phone' => 'nullable|string|max:20',
            'shop_name' => 'nullable|required_if:user_type,shop|string|max:160',
            'gst_number' => 'nullable|string|max:40',
            'city' => 'nullable|string|max:80',
            'state' => 'nullable|string|max:80',
            'address' => 'required|string',
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $isShop = ($data['user_type'] ?? 'shop') === 'shop';
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => 'customer',
            'user_type' => $isShop ? 'shop' : 'individual',
            'shop_name' => $isShop ? $data['shop_name'] : null,
            'gst_number' => $data['gst_number'] ?? null,
            'city' => $data['city'] ?? null,
            'state' => $data['state'] ?? null,
            'address' => $data['address'],
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.orders.create', ['user_id' => $user->id])
            ->with('success', 'Retailer created. Add products and save the order.')
            ->with('shop_login', [
                'name' => $user->name,
                'username' => $user->email,
                'password' => $data['password'],
            ]);
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $staffRoles = ['admin', 'sub_admin', 'sales_executive'];
        if (Auth::user()->role === 'super_admin') {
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
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        return $payload;
    }
}
