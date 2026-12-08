<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UsageRepository;
use App\Support\Str;

/** بررسی و کسر سهمیه روزانه (چت و API) با مبنای نیمه‌شب تهران */
final class QuotaService
{
    public const KIND_CHAT = UsageRepository::KIND_CHAT;
    public const KIND_API = UsageRepository::KIND_API;

    /** مدیر سیستم سهمیه نامحدود دارد (null) */
    public static function limitFor(array $user, string $kind): ?int
    {
        if (($user['role'] ?? 'user') === 'admin') {
            return null;
        }
        $field = $kind === self::KIND_CHAT ? 'chat_daily_limit' : 'api_daily_limit';
        return max(0, (int) ($user[$field] ?? 0));
    }

    public static function usedFor(array $user, string $kind): int
    {
        return UsageRepository::used((int) $user['id'], $kind);
    }

    public static function remainingFor(array $user, string $kind): ?int
    {
        $limit = self::limitFor($user, $kind);
        if ($limit === null) {
            return null;
        }
        return max(0, $limit - self::usedFor($user, $kind));
    }

    /** @throws ApiException */
    public static function ensure(array $user, string $kind): void
    {
        $limit = self::limitFor($user, $kind);
        if ($limit === null) {
            return;
        }
        if (self::usedFor($user, $kind) >= $limit) {
            $label = $kind === self::KIND_CHAT ? 'چت' : 'API';
            throw ApiException::quota(
                'سهمیه روزانه ' . $label . ' شما به پایان رسیده است ('
                . fa_digits((string) $limit) . ' درخواست در روز). فردا دوباره تلاش کنید یا طرح خود را ارتقا دهید.'
            );
        }
    }

    /** فقط پس از پاسخ موفق فراخوانی می‌شود */
    public static function consume(array $user, string $kind): void
    {
        if (self::limitFor($user, $kind) === null && ($user['role'] ?? 'user') === 'admin') {
            return;
        }
        UsageRepository::increment((int) $user['id'], $kind);
    }

    /** @return array{chat:int, api:int, total:int} */
    public static function summary(array $user): array
    {
        return UsageRepository::todaySummary((int) $user['id']);
    }

    /** متن خلاصه سهمیه برای نمایش در داشبورد */
    public static function describe(array $user, string $kind): string
    {
        $limit = self::limitFor($user, $kind);
        if ($limit === null) {
            return 'نامحدود';
        }
        $remaining = max(0, $limit - self::usedFor($user, $kind));
        return Str::persianNumber($remaining) . ' از ' . Str::persianNumber($limit);
    }
}
