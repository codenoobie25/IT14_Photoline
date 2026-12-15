<x-guest-layout>
    <div class="photoline-login-heading">
        <h2>Reset Password</h2>
        <p>Enter the Branch Manager email address and we will send a password reset link. Staff accounts should ask the Branch Manager to update their password.</p>
    </div>

    <x-auth-session-status class="photoline-status" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="photoline-form-group">
            <label for="email" class="photoline-field-label">Email Address</label>
            <input id="email" class="photoline-field" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email')
                <div class="photoline-error">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="photoline-login-button">
            Send Password Reset Link
        </button>

        <div class="photoline-login-options" style="justify-content: center; margin-top: 16px;">
            <a class="photoline-forgot" href="{{ route('login') }}">Back to login</a>
        </div>
    </form>
</x-guest-layout>
