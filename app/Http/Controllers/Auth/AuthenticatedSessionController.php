<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request)
    {
        $request->authenticate();

        $request->session()->regenerate();

        // If it's an API/AJAX request, keep Breeze's 204 behavior
        if ($request->expectsJson()) {
            return response()->noContent();
        }

        // For form login, redirect by role
        $user = $request->user();
        if ($user && $user->role === 'admin') {
            return redirect()->intended(route('admin.dashboard'));
        }

        // Default destination for non-admins
        return redirect()->intended('/dashboard');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect('/admin/login');
    }
}
