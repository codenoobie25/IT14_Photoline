<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /** Display the login view. */
    public function create(): View
    {
        $staffAccounts = Staff::where('email', '!=', 'photolinemanager@gmail.com')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'staff_id', 'first_name', 'middle_name', 'last_name', 'position']);

        return view('auth.login', compact('staffAccounts'));
    }

    /** Authenticate and send the account to its own dashboard. */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        if (Auth::guard('staff')->check()) {
            return redirect()->route('staff.dashboard');
        }

        $manager = Auth::guard('web')->user();

        if ($manager && strtolower((string) $manager->email) === 'photolinemanager@gmail.com') {
            return redirect()->route('branch-manager.dashboard');
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => 'This account is not authorized to access the Photoline dashboard.',
        ]);
    }

    /** Quickly switch from one logged-in staff account to another with password verification. */
    public function switchStaff(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('switchStaff', [
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'switch-staff:' . (int) $data['staff_id'] . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput(['switch_staff_id' => $data['staff_id']])
                ->withErrors(['password' => "Too many attempts. Please try again in {$seconds} seconds."], 'switchStaff');
        }

        $switched = Auth::guard('staff')->attempt([
            'id' => (int) $data['staff_id'],
            'password' => (string) $data['password'],
        ]);

        if (! $switched) {
            RateLimiter::hit($throttleKey);

            return back()
                ->withInput(['switch_staff_id' => $data['staff_id']])
                ->withErrors(['password' => 'Incorrect password for the selected staff account.'], 'switchStaff');
        }

        RateLimiter::clear($throttleKey);
        Auth::guard('web')->logout();
        $request->session()->regenerate();

        $activeStaff = Auth::guard('staff')->user();

        return redirect()
            ->route('staff.dashboard')
            ->with('success', 'Switched account to ' . ($activeStaff->full_name ?? 'Staff') . '.');
    }

    /** Log out both guards to avoid a mixed manager/staff session. */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        Auth::guard('staff')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
