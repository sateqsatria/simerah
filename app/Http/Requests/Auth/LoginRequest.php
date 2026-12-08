<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Http;
use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;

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

        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],

            'k-captcha-response' => [
                'required',
                'string',

                function (string $attribute, mixed $value, Closure $fail): void {

                    try {

                        $response = Http::asForm()
                            ->connectTimeout(5)
                            ->timeout(10)
                            ->post(
                                'https://ais.pertanian.go.id/analytics/captcha/api/siteverify',
                                [
                                    'secret' => config('services.recaptcha.secret_key'),
                                    'response' => $value,
                                ]
                            );

                        // Periksa respons dari server CAPTCHA
                        if (
                            !$response->successful() ||
                            $response->json('success') !== true
                        ) {
                            $fail('Captcha tidak valid. Silakan coba kembali.');
                            return;
                        }
                    } catch (ConnectionException $e) {

                        // Catat error untuk keperluan debugging
                        Log::error('CAPTCHA connection failed', [
                            'message' => $e->getMessage(),
                        ]);

                        $fail('Layanan CAPTCHA sedang tidak tersedia. Silakan coba beberapa saat lagi.');
                        return;
                    } catch (\Throwable $e) {

                        Log::error('CAPTCHA verification error', [
                            'message' => $e->getMessage(),
                        ]);

                        $fail('Terjadi kesalahan saat memverifikasi CAPTCHA.');
                        return;
                    }
                },
            ],
        ];

        // return [
        //     'email' => ['required', 'string', 'email'],
        //     'password' => ['required', 'string'],

        // 'g-recaptcha-response' => [
        //     'required',
        //     function ($attribute, $value, $fail) {
        //         try {
        //             $response = Http::asForm()
        //                 ->timeout(10)
        //                 ->post('https://www.google.com/recaptcha/api/siteverify', [
        //                     'secret' => config('services.recaptcha.secret_key'),
        //                     'response' => $value,
        //                     'remoteip' => request()->ip(),
        //                 ]);

        //             if (
        //                 !$response->successful() ||
        //                 !$response->json('success')
        //             ) {
        //                 $fail('Verifikasi CAPTCHA gagal. Silakan coba kembali.');
        //             }
        //         } catch (\Throwable $e) {
        //             $fail('Tidak dapat menghubungi server CAPTCHA. Silakan coba kembali.');
        //         }
        //     },
        // ],
        // ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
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

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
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
        return Str::transliterate(Str::lower($this->string('email')) . '|' . $this->ip());
    }
}
