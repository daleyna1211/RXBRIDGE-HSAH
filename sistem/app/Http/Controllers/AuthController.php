<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $identity = $credentials['identifier'];
        $authenticated = Auth::attempt(['email' => $identity, 'password' => $credentials['password']], $request->boolean('remember'))
            || Auth::attempt(['login_id' => $identity, 'password' => $credentials['password']], $request->boolean('remember'));

        if (! $authenticated) {
            throw ValidationException::withMessages([
                'identifier' => 'ID pengguna atau kata laluan tidak sah.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended($this->dashboardPath(Auth::user()->role));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function dashboardPath(UserRole $role): string
    {
        return match ($role) {
            UserRole::Admin => '/admin',
            UserRole::Prescriber => '/dashboard-pemohon',
            UserRole::Dis => '/dashboard-dis',
            UserRole::Kpf => '/dashboard-kpf',
            UserRole::Director => '/dashboard-pengarah',
            UserRole::Ufl => '/dashboard-ufl',
            UserRole::OpIp => '/dashboard-op-ip',
        };
    }
}
