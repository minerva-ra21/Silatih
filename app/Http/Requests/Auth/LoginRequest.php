<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            // Satu field untuk email ATAU nomor_badge
            'login'    => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $loginRaw = (string) $this->input('login');
        $isEmail  = filter_var($loginRaw, FILTER_VALIDATE_EMAIL);

        // Siapkan kredensial dinamis: email atau nomor_badge
        $credentials = [
            $isEmail ? 'email' : 'nomor_badge' => $isEmail
                ? Str::lower(trim($loginRaw))                                  // email → lower
                : Str::upper(trim(preg_replace('/\s+/u', ' ', $loginRaw))),    // badge → upper + collapse spasi
            'password' => (string) $this->input('password'),
        ];

        $remember = (bool) $this->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($this->throttleKey());
            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) return;

        event(new Lockout($this));
        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        $raw = (string) $this->input('login', '');
        $norm = filter_var($raw, FILTER_VALIDATE_EMAIL)
            ? Str::lower(trim($raw))                      // email
            : Str::upper(trim(preg_replace('/\s+/u', ' ', $raw))); // badge
        $norm = Str::transliterate($norm);

        return $norm.'|'.$this->ip();
    }
}
