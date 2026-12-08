<?php

declare(strict_types=1);

namespace App\Services\Gateway;

use RuntimeException;

/** پیکربندی ناقص سرویس‌دهنده (مثلاً نبود Account ID کلادفلر) */
final class ProviderConfigurationException extends RuntimeException
{
}
