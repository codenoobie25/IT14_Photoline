<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->input('login_mode') === 'staff_quick') {
            return [
                'login_mode' => ['required', 'in:staff_quick'],
                'staff_id' => ['required', 'integer', 'exists:staff,id'],
                'password' => ['required', 'string'],
            ];
        }

        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $remember = $this->boolean('remember');

        if ($this->input('login_mode') === 'staff_quick') {
            $ok = Auth::guard('staff')->attempt([
                'id' => (int) $this->input('staff_id'),
                'password' => (string) $this->input('password'),
            ], $remember);

            if ($ok) {
                Auth::guard('web')->logout();
                RateLimiter::clear($this->throttleKey());

                return;
            }

            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'password' => 'Incorrect password for the selected staff account.',
            ]);
        }

        $credentials = [
            'email' => Str::lower(trim((string) $this->input('email'))),
            'password' => (string) $this->input('password'),
        ];

        // 1) Branch manager account (users table)
        if (Auth::guard('web')->attempt($credentials, $remember)) {
            Auth::guard('staff')->logout();
        }
        // 2) Staff account (staff table)
        elseif (Auth::guard('staff')->attempt($credentials, $remember)) {
            Auth::guard('web')->logout();
        } else {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());
        $field = $this->input('login_mode') === 'staff_quick' ? 'password' : 'email';

        throw ValidationException::withMessages([
            $field => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        $identifier = $this->input('login_mode') === 'staff_quick'
            ? 'staff:' . (int) $this->input('staff_id')
            : Str::lower($this->string('email'));

        return Str::transliterate($identifier.'|'.$this->ip());
    }
}
