<?php

declare(strict_types=1);

namespace App\Services\Gateway;

use App\Support\Settings;

/**
 * طبقه‌بندی خطاهای سرویس‌دهنده و تعیین اقدام مناسب
 * (Failover، Cooldown، Disable یا بازگرداندن خطا به کاربر).
 */
final class ErrorClassifier
{
    /**
     * @return array{action:string, target:string, cooldown:?int, disable:bool, status:int, message:string, type:string, code:?string}
     *   action: failover | abort
     *   target: key | model | model_provider | none
     */
    public static function classify(HttpResponse $response): array
    {
        $status = $response->status;
        $message = $response->errorMessage();
        $lower = mb_strtolower($message);
        $retryAfter = (int) ($response->header('Retry-After') ?? 0);

        // خطای شبکه یا تایم‌اوت (cURL)
        if ($status === 0 || in_array($response->errno, [6, 7, 28, 35, 52, 55, 56], true)) {
            $reason = match ($response->abortReason) {
                'ttfb_timeout' => 'سرویس‌دهنده در زمان مجاز شروع به پاسخ نکرد (TTFB).',
                'stall_timeout' => 'جریان پاسخ برای مدت طولانی متوقف شد.',
                default => 'عدم دسترسی به سرویس‌دهنده: ' . $message,
            };
            return self::result('failover', 'model_provider', null, false, 503, $reason, 'server_error', 'upstream_timeout');
        }

        if ($status === 429) {
            $daily = self::looksLikeDailyQuota($lower) || $retryAfter > 3600;
            if ($daily) {
                $seconds = (int) Settings::get('cooldown_seconds_daily_quota', '360') * 60;
            } else {
                $seconds = $retryAfter > 0 ? $retryAfter : (int) Settings::get('cooldown_seconds_429', '60');
            }
            return self::result('failover', 'key', max(10, $seconds), false, 429, $message, 'rate_limit_error', $daily ? 'daily_quota_exceeded' : 'rate_limit_exceeded');
        }

        if ($status === 401) {
            return self::result('failover', 'key', null, true, 503, $message, 'authentication_error', 'invalid_api_key');
        }

        // 402/403 اغلب مربوط به اعتبار حساب یا اشتراک است، نه کلید نامعتبر؛
        // کلید را برای همیشه غیرفعال نمی‌کنیم و فقط چند ساعت استراحت می‌دهیم.
        if (in_array($status, [402, 403], true)) {
            if ($status === 403 && !self::looksLikeBilling($lower)) {
                return self::result('failover', 'key', null, true, 503, $message, 'authentication_error', 'invalid_api_key');
            }
            $seconds = (int) Settings::get('cooldown_seconds_daily_quota', '360') * 60;
            return self::result('failover', 'key', max(600, $seconds), false, 503, $message, 'billing_error', 'billing_or_subscription');
        }

        if ($status === 404) {
            return self::result('failover', 'model', null, true, 503, $message, 'invalid_request_error', 'model_not_found');
        }

        if ($status === 400 || $status === 422) {
            if (self::isContextLengthError($lower)) {
                return self::result('failover', 'none', null, false, 400, $message, 'invalid_request_error', 'context_length_exceeded');
            }
            return self::result('abort', 'none', null, false, 400, $message, 'invalid_request_error', null);
        }

        if ($status === 408 || $status >= 500) {
            return self::result('failover', 'model_provider', null, false, 503, $message, 'server_error', null);
        }

        return self::result('failover', 'model_provider', null, false, 502, $message, 'server_error', null);
    }

    private static function looksLikeDailyQuota(string $message): bool
    {
        $needles = ['per day', 'daily', 'rpd', 'per-day', 'روزانه', 'daily limit', 'day limit'];
        foreach ($needles as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }
        return str_contains($message, 'quota') && str_contains($message, 'exceed');
    }

    private static function looksLikeBilling(string $message): bool
    {
        $needles = [
            'balance', 'billing', 'credit', 'subscription', 'payment', 'insufficient',
            'quota', 'top up', 'top-up', 'plan', 'اعتبار', 'شارژ', 'اشتراک',
        ];
        foreach ($needles as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }
        return false;
    }

    private static function isContextLengthError(string $message): bool
    {
        return str_contains($message, 'context_length')
            || (str_contains($message, 'context') && (str_contains($message, 'length') || str_contains($message, 'too long')))
            || str_contains($message, 'maximum context')
            || str_contains($message, 'too many tokens');
    }

    /** @return array{action:string, target:string, cooldown:?int, disable:bool, status:int, message:string, type:string, code:?string} */
    private static function result(
        string $action,
        string $target,
        ?int $cooldown,
        bool $disable,
        int $status,
        string $message,
        string $type,
        ?string $code
    ): array {
        return [
            'action' => $action,
            'target' => $target,
            'cooldown' => $cooldown,
            'disable' => $disable,
            'status' => $status,
            'message' => $message,
            'type' => $type,
            'code' => $code,
        ];
    }
}
