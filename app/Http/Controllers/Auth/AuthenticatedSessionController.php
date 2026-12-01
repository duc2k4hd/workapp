<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $landingRoute = 'dashboard';
        $user = $request->user();
        if ($user !== null) {
            $user->forceFill(['last_login_at' => now()])->save();
            $setting = $user->getOrCreateSetting();
            if (Route::has((string) $setting->default_landing_route)) {
                $landingRoute = (string) $setting->default_landing_route;
            }
        }

        return redirect()->intended(route($landingRoute));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Bạn đã đăng xuất an toàn.')
            ->with('clear_pwa_cache', true);
    }
}
