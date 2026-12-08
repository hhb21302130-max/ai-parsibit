<?php

declare(strict_types=1);

namespace App\Support;

/** ساختار ساده صفحه‌بندی برای جداول پنل */
final class Pagination
{
    /**
     * @param array<int, array<string, mixed>> $items
     * @return array{items:array<int,array<string,mixed>>, total:int, page:int, per_page:int, pages:int, from:int, to:int}
     */
    public static function make(array $items, int $total, int $page, int $perPage): array
    {
        $perPage = max(1, $perPage);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $from = $total === 0 ? 0 : ($page - 1) * $perPage + 1;
        $to = min($total, $page * $perPage);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
            'from' => $from,
            'to' => $to,
        ];
    }
}
