<?php

declare(strict_types=1);

namespace App\Http;

use RuntimeException;

/** خطاهای HTTP قابل نمایش (۴۰۳، ۴۰۴، ۴۱۹، ...) */
class HttpException extends RuntimeException
{
    public function __construct(
        public int $status,
        string $message = '',
        public array $headers = [],
    ) {
        parent::__construct($message !== '' ? $message : self::defaultMessage($status));
    }

    public static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'درخواست نامعتبر است.',
            401 => 'برای دسترسی باید وارد شوید.',
            403 => 'شما به این بخش دسترسی ندارید.',
            404 => 'صفحه مورد نظر یافت نشد.',
            405 => 'این متد برای این آدرس مجاز نیست.',
            419 => 'اعتبار فرم منقضی شده است. صفحه را دوباره بارگذاری کنید.',
            429 => 'تعداد درخواست‌ها بیش از حد مجاز است.',
            500 => 'خطای غیرمنتظره‌ای رخ داد.',
            503 => 'سرویس موقتاً در دسترس نیست.',
            default => 'خطا در پردازش درخواست.',
        };
    }
}
