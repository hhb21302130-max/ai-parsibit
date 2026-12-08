<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\LogRepository;
use App\Repositories\ProviderRepository;

/** مشاهده لاگ درخواست‌ها (مدیر سیستم) */
final class LogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'source' => $request->string('source'),
            'status' => $request->string('status'),
            'provider_id' => $request->int('provider_id'),
            'q' => $request->string('q'),
            'user_id' => $request->int('user_id'),
        ];

        $page = max(1, $request->int('page', 1));
        $logs = LogRepository::paginate($filters, $page, 25);

        return $this->view('panel/logs/index', [
            'pageTitle' => 'لاگ درخواست‌ها',
            'logs' => $logs,
            'filters' => $filters,
            'providers' => ProviderRepository::all(false),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $log = LogRepository::find((int) $id);
        if ($log === null) {
            return $this->error('لاگ یافت نشد.', '/panel/logs');
        }

        return $this->view('panel/logs/show', [
            'pageTitle' => 'جزئیات لاگ #' . fa_digits((string) $log['id']),
            'log' => $log,
        ]);
    }
}
