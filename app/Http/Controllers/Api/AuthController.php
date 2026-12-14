<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:6|confirmed',
            'user_type' => 'required|in:individual,shop',
            'shop_name' => 'nullable|required_if:user_type,shop|string|max:160',
            'gst_number' => 'nullable|string|max:40',
            'city' => 'nullable|string|max:80',
            'state' => 'nullable|string|max:80',
            'address' => 'nullable|string',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => 'customer',
            'user_type' => $data['user_type'],
            'shop_name' => $data['user_type'] === 'shop' ? ($data['shop_name'] ?? null) : null,
            'gst_number' => $data['gst_number'] ?? null,
            'city' => $data['city'] ?? null,
            'state' => $data['state'] ?? null,
            'address' => $data['address'] ?? null,
            'is_active' => true,
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required_without:login|nullable|string|max:120',
            'login' => 'required_without:email|nullable|string|max:120',
            'password' => 'required',
            'portal' => 'nullable|in:shop,admin',
        ]);

        $login = trim((string) ($data['login'] ?? $data['email'] ?? ''));
        $user = $this->findUser($login);

        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->is_active) {
            throw ValidationException::withMessages(['email' => ['Invalid credentials.']]);
        }

        $portal = $data['portal'] ?? null;
        if ($portal === 'admin' && ! $user->isStaff()) {
            throw ValidationException::withMessages(['email' => ['This account is not a staff account.']]);
        }
        if ($portal === 'shop' && ($user->isStaff() || $user->role !== 'customer')) {
            throw ValidationException::withMessages(['email' => ['Use a shop owner account, or switch to Admin sign-in.']]);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json(['user' => $user, 'token' => $token]);
    }

    private function findUser(string $login): ?User
    {
        if ($login === '') {
            return null;
        }

        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return User::where('email', $login)->first();
        }

        $digits = preg_replace('/\D+/', '', $login) ?? '';
        if (str_starts_with($digits, '91') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = substr($digits, 1);
        }
        if (strlen($digits) !== 10) {
            return null;
        }

        return User::where(function ($q) use ($digits, $login) {
            $q->where('phone', $digits)
                ->orWhere('phone', $login)
                ->orWhere('phone', '91'.$digits)
                ->orWhere('phone', '+91'.$digits)
                ->orWhere('phone', '0'.$digits);
        })->first();
    }

    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);
        $user = User::where('email', $data['email'])->where('is_active', true)->first();

        if (! $user) {
            throw ValidationException::withMessages(['email' => ['No active account found for this email.']]);
        }

        $token = Password::broker()->createToken($user);

        return response()->json([
            'message' => 'Account found. Choose a new password.',
            'email' => $user->email,
            'token' => $token,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return response()->json(['message' => 'Password updated. Please sign in.']);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'shop_name' => 'nullable|string|max:160',
            'gst_number' => 'nullable|string|max:40',
            'city' => 'nullable|string|max:80',
            'state' => 'nullable|string|max:80',
            'address' => 'nullable|string',
        ]);

        // Retailers cannot change shop name or mobile via profile.
        if ($user->role === 'customer') {
            unset($data['shop_name']);
        }
        unset($data['phone']);

        $user->fill($data)->save();

        return response()->json(['user' => $user->fresh()]);
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => 'required',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['Current password is incorrect.']]);
        }

        $user->password = $data['password'];
        $user->save();

        return response()->json(['message' => 'Password updated.']);
    }

    public function contact(Request $request)
    {
        $dealer = User::whereIn('role', User::FULL_ADMIN_ROLES)->where('is_active', true)->orderBy('id')->first();
        $payload = [
            'dealer' => [
                'name' => config('brand.name', 'Patel Shoe Line'),
                'phone' => $dealer?->phone ?: '9999999999',
                'email' => 'hello@patelshoeline.com',
                'address' => 'Latur, Maharashtra',
            ],
        ];

        if ($request->user()->canPlaceOrdersForShops()) {
            $payload['shops'] = User::where('role', 'customer')
                ->where('user_type', 'shop')
                ->where('is_active', true)
                ->orderBy('shop_name')
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'email', 'shop_name', 'gst_number', 'city', 'state', 'address']);
        }

        return response()->json($payload);
    }

    public function createRetailer(Request $request)
    {
        abort_unless($request->user()?->canCreateShopUsers(), 403);

        $data = $request->validate([
            'user_type' => 'required|in:individual,shop',
            'name' => 'required|string|max:120',
            'email' => ['nullable', 'email', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'max:20', Rule::unique('users', 'phone')],
            'shop_name' => 'nullable|required_if:user_type,shop|string|max:160',
            'gst_number' => 'nullable|string|max:40',
            'city' => 'nullable|string|max:80',
            'state' => 'nullable|string|max:80',
            'address' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $isShop = ($data['user_type'] ?? 'shop') === 'shop';
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => 'customer',
            'user_type' => $isShop ? 'shop' : 'individual',
            'shop_name' => $isShop ? ($data['shop_name'] ?? null) : null,
            'gst_number' => $data['gst_number'] ?? null,
            'city' => $data['city'] ?? null,
            'state' => $data['state'] ?? null,
            'address' => $data['address'],
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Retailer created.',
            'data' => $user->only(['id', 'name', 'phone', 'email', 'shop_name', 'city', 'state', 'address']),
        ], 201);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }
}
