<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/** رندر قالب‌های PHP ساده با پشتیبانی از layout */
final class View
{
    /** @var array<string, mixed> */
    private static array $shared = [];

    /** @param array<string, mixed> $data */
    public static function share(array $data): void
    {
        self::$shared = array_merge(self::$shared, $data);
    }

    /** @param array<string, mixed> $data */
    public static function render(string $view, array $data = [], ?string $layout = null): string
    {
        $content = self::capture($view, $data);
        if ($layout === null) {
            return $content;
        }
        return self::capture($layout, array_merge($data, ['content' => $content]));
    }

    /** @param array<string, mixed> $data */
    public static function capture(string $view, array $data = []): string
    {
        $path = BASE_PATH . '/app/views/' . $view . '.php';
        if (!is_file($path)) {
            throw new RuntimeException('قالب یافت نشد: ' . $view);
        }

        $variables = array_merge(self::$shared, $data);
        $variables['__view'] = $view;
        extract($variables, EXTR_SKIP);

        ob_start();
        try {
            include $path;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
