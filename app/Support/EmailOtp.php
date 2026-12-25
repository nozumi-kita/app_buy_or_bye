<?php

namespace App\Support;

use App\Enums\OtpPurpose;
use App\Models\User;
use App\Notifications\EmailAlreadyRegisteredNotification;
use App\Notifications\EmailOtpNotification;
use Carbon\CarbonInterval;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

final class EmailOtp
{
    public const EXPIRE_MINUTES = 10;

    public const MAX_ATTEMPTS = 3;

    private function __construct(
        private readonly OtpPurpose $purpose,
        public readonly string $email,
        public readonly array $payload,
        private readonly string $hashedCode,
    ) {}

    public static function send(OtpPurpose $purpose, string $email, array $payload): void
    {
        self::ensureCanSendTo($email);

        $code = Str::padLeft((string) random_int(0, 999999), 6, '0');

        Cache::put(self::cacheKey($purpose), [
            'email' => $email,
            'payload' => $payload,
            'hashed_code' => Hash::make($code),
        ], now()->plus(minutes: self::EXPIRE_MINUTES));

        $isRegistered = User::where('email', $email)->exists();

        Notification::route('mail', $email)->notify(
            $isRegistered
                ? new EmailAlreadyRegisteredNotification
                : new EmailOtpNotification($purpose, $code)
        );
    }

    public static function current(OtpPurpose $purpose): ?self
    {
        $entry = Cache::get(self::cacheKey($purpose));

        return $entry === null
            ? null
            : new self($purpose, $entry['email'], $entry['payload'], $entry['hashed_code']);
    }

    public function resend(): void
    {
        self::send($this->purpose, $this->email, $this->payload);
    }

    public function verify(#[SensitiveParameter] string $code): void
    {
        $attempts = RateLimiter::hit('email-otp:attempts:'.hash('sha256', $this->hashedCode), self::EXPIRE_MINUTES * 60);

        if ($attempts <= self::MAX_ATTEMPTS && Hash::check($code, $this->hashedCode)) {
            Cache::forget(self::cacheKey($this->purpose));

            return;
        }

        throw ValidationException::withMessages([
            'code' => $attempts >= self::MAX_ATTEMPTS
                ? '入力回数の上限に達しました。メールを再送信してください。'
                : '認証コードが正しくありません。',
        ]);
    }

    private static function ensureCanSendTo(string $email): void
    {
        $address = hash('sha256', $email);
        $ip = Request::ip();

        $limits = [
            ["email-otp:send:minute:{$address}|{$ip}", 60, 2],
            ["email-otp:send:hour:{$address}|{$ip}", 3600, 3],
            ["email-otp:send:total:{$address}", 3600, 5],
            ["email-otp:send:day:{$address}", 86400, 10],
            ["email-otp:send:ip-hour:{$ip}", 3600, 10],
            ["email-otp:send:ip-day:{$ip}", 86400, 20],
        ];

        // 上限の確認。この時点で上限に達していたらそこで処理は終了。
        foreach ($limits as [$key, $seconds, $maxSends]) {
            if (RateLimiter::tooManyAttempts($key, $maxSends)) {
                self::throwTooManySends($key);
            }
        }

        // 同時にきたリクエストで上の確認を通ってしまっても、加算後の回数で上限を超えた処理はここで止める。
        foreach ($limits as [$key, $seconds, $maxSends]) {
            if (RateLimiter::hit($key, $seconds) > $maxSends) {
                self::throwTooManySends($key);
            }
        }
    }

    private static function cacheKey(OtpPurpose $purpose): string
    {
        return "email-otp:{$purpose->value}:".hash('sha256', Session::getId());
    }

    private static function throwTooManySends(string $key): never
    {
        $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
        $wait = CarbonInterval::minutes($minutes)->cascade()->forHumans(['join' => '']);

        throw ValidationException::withMessages([
            'email' => "メールの送信回数が上限に達しました。約{$wait}後に再度お試しください。",
        ]);
    }
}
