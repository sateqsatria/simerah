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
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $decaySeconds = (int) config('auth.login_throttle.decay_seconds', 300);

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            // Tambah hitungan gagal dengan masa tunggu sesuai konfigurasi (300 detik = 5 menit)
            RateLimiter::hit($this->throttleKey(), $decaySeconds);

            $maxAttempts = (int) config('auth.login_throttle.max_attempts', 5);
            $remaining = RateLimiter::remaining($this->throttleKey(), $maxAttempts);

            // Jika percobaan ke-5 baru saja gagal, langsung tampilkan pesan lockout
            if ($remaining <= 0) {
                $this->ensureIsNotRateLimited();
            }

            throw ValidationException::withMessages([
                'email' => "Email atau kata sandi salah. Sisa percobaan: {$remaining} kali.",
            ]);
        }

        // Reset hitungan gagal saat login berhasil
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Pastikan request login belum melewati batas maksimum percobaan.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $maxAttempts = (int) config('auth.login_throttle.max_attempts', 5);

        if (! RateLimiter::tooManyAttempts($this->throttleKey(), $maxAttempts)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());
        $minutes = (int) ceil($seconds / 60);

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan login gagal. Akun dikunci sementara, silakan coba lagi dalam {$minutes} menit ({$seconds} detik).",
        ]);
    }

    /**
     * Kunci unik berdasarkan kombinasi email dan alamat IP.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')) . '|' . $this->ip());
    }
}
