<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && Auth::user()->role === 'customer') {
            return redirect()->route('account.orders');
        }

        return view('frontend.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => 'required|string|max:120',
            'password' => 'required',
        ], [
            'login.required' => 'Enter your email or mobile number.',
        ]);

        $login = trim($data['login']);
        $user = $this->findCustomerByLogin($login);

        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->is_active || $user->isAdmin() || $user->role !== 'customer') {
            throw ValidationException::withMessages([
                'login' => 'Invalid email/mobile or password.',
            ]);
        }

        // Keep intended URL / cart query params across regenerate.
        $intended = $request->session()->pull('url.intended');
        $orderDraft = $request->session()->get('order_draft');

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($orderDraft !== null) {
            $request->session()->put('order_draft', $orderDraft);
        }
        if ($intended) {
            $request->session()->put('url.intended', $intended);
        }

        return redirect()->intended(route('account.orders'));
    }

    public function showRegister()
    {
        return view('frontend.auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'phone' => [
                'required',
                'string',
                'regex:/^(\+91[\-\s]?|91[\-\s]?|0)?[6-9]\d{9}$/',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $normalized = $this->normalizePhone((string) $value);
                    if (strlen($normalized) !== 10 || ! preg_match('/^[6-9]\d{9}$/', $normalized)) {
                        $fail('Enter a valid 10-digit mobile number.');

                        return;
                    }
                    $taken = User::where('role', 'customer')
                        ->where(function ($q) use ($normalized) {
                            $q->where('phone', $normalized)
                                ->orWhere('phone', '91'.$normalized)
                                ->orWhere('phone', '+91'.$normalized)
                                ->orWhere('phone', '0'.$normalized);
                        })
                        ->exists();
                    if ($taken) {
                        $fail('This mobile number is already registered.');
                    }
                },
            ],
            'password' => ['required', 'confirmed', PasswordRule::min(6)],
            'user_type' => 'required|in:individual,shop',
            'shop_name' => 'nullable|required_if:user_type,shop|string|max:160',
            'gst_number' => 'nullable|string|max:40',
            'city' => 'nullable|string|max:80',
            'state' => 'nullable|string|max:80',
            'address' => 'nullable|string',
        ], [
            'phone.required' => 'Mobile number is required.',
            'phone.regex' => 'Enter a valid Indian mobile number (10 digits).',
            'shop_name.required_if' => 'Business name is required.',
        ]);

        $phone = $this->normalizePhone($data['phone']);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $phone,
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

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.orders')->with('success', 'Welcome! Your account is ready.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgot()
    {
        return view('frontend.auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->where('role', 'customer')->first();
        if (! $user || ! $user->is_active) {
            return back()->withErrors(['email' => 'No active account found for this email.']);
        }

        $token = Password::broker()->createToken($user);
        $resetUrl = url(route('password.reset', ['token' => $token, 'email' => $user->email], false));

        return back()
            ->with('success', 'Password reset link ready.')
            ->with('reset_url', $resetUrl);
    }

    public function showReset(Request $request, string $token)
    {
        return view('frontend.auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(6)],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                if ($user->role !== 'customer') {
                    return;
                }
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Password updated. Please sign in.')
            : back()->withErrors(['email' => __($status)]);
    }

    private function findCustomerByLogin(string $login): ?User
    {
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return User::where('email', $login)->where('role', 'customer')->first();
        }

        $phone = $this->normalizePhone($login);
        if (strlen($phone) !== 10) {
            return null;
        }

        return User::where('role', 'customer')
            ->where(function ($q) use ($phone, $login) {
                $q->where('phone', $phone)
                    ->orWhere('phone', $login)
                    ->orWhere('phone', '91'.$phone)
                    ->orWhere('phone', '+91'.$phone)
                    ->orWhere('phone', '0'.$phone);
            })
            ->first();
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '91') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }
}
