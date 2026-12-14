<?php

namespace App\Http\Controllers\Admin;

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
        if (Auth::check() && Auth::user()->isStaff()) {
            return redirect()->route(
                Auth::user()->isSalesExecutive() ? 'admin.orders.index' : 'admin.dashboard'
            );
        }

        return view('admin.auth.login');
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
        $user = $this->findAdminByLogin($login);

        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->isStaff() || ! $user->is_active) {
            throw ValidationException::withMessages([
                'login' => 'Invalid email/mobile or password.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route(
            $user->isSalesExecutive() ? 'admin.orders.index' : 'admin.dashboard'
        );
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function showForgot()
    {
        return view('admin.auth.forgot');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! $user->isStaff() || ! $user->is_active) {
            return back()->withErrors(['email' => 'No active staff account found for this email.']);
        }

        $token = Password::broker()->createToken($user);
        $resetUrl = url(route('admin.password.reset', [
            'token' => $token,
            'email' => $user->email,
        ], false));

        return back()
            ->with('success', 'Password reset link ready. Use the link below (email is logged locally).')
            ->with('reset_url', $resetUrl);
    }

    public function showReset(Request $request, string $token)
    {
        return view('admin.auth.reset', [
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
                if (! $user->isStaff()) {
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
            ? redirect()->route('admin.login')->with('success', 'Password updated. Please sign in.')
            : back()->withErrors(['email' => __($status)]);
    }

    private function findAdminByLogin(string $login): ?User
    {
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return User::where('email', $login)->whereIn('role', User::STAFF_ROLES)->first();
        }

        $phone = $this->normalizePhone($login);
        if (strlen($phone) !== 10) {
            return null;
        }

        return User::whereIn('role', User::STAFF_ROLES)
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
