<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\CategoryRepository;
use App\Repositories\LogRepository;
use App\Repositories\ModelRepository;
use App\Repositories\ProviderKeyRepository;
use App\Repositories\ProviderRepository;
use App\Repositories\UsageRepository;
use App\Repositories\UserRepository;
use App\Services\QuotaService;
use App\Support\Config;
use App\Support\Jalali;

/** پیشخوان کاربری با تاریخ/ساعت شمسی و سهمیه روز */
final class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $isAdmin = $this->isAdmin();
        $planKey = (string) ($user['plan'] ?? 'free');
        $plans = (array) Config::get('app.plans', []);
        $plan = $plans[$planKey] ?? $plans['free'] ?? ['title' => 'ساده'];

        $data = [
            'pageTitle' => 'پیشخوان',
            'calendar' => Jalali::monthGrid(),
            'todayLabel' => Jalali::today('l j F Y'),
            'planTitle' => $isAdmin ? 'مدیر سیستم' : (string) ($plan['panel_title'] ?? $plan['title'] ?? 'ساده'),
            'chatLimit' => QuotaService::limitFor($user, QuotaService::KIND_CHAT),
            'chatUsed' => QuotaService::usedFor($user, QuotaService::KIND_CHAT),
            'apiLimit' => QuotaService::limitFor($user, QuotaService::KIND_API),
            'apiUsed' => QuotaService::usedFor($user, QuotaService::KIND_API),
            'recentLogs' => LogRepository::recentForUser((int) $user['id'], 6),
            'usageDays' => UsageRepository::lastDays((int) $user['id'], 7),
            'isAdmin' => $isAdmin,
        ];

        if ($isAdmin) {
            $startOfDay = (new \DateTimeImmutable('now', new \DateTimeZone((string) config('app.timezone', 'Asia/Tehran'))))
                ->setTime(0, 0, 0)
                ->setTimezone(new \DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s');

            $data += [
                'stats' => [
                    'users' => UserRepository::countAll(),
                    'providers' => ProviderRepository::countAll(),
                    'healthy_providers' => ProviderRepository::countHealthy(),
                    'keys' => ProviderKeyRepository::countAll(),
                    'problem_keys' => ProviderKeyRepository::countProblems(),
                    'models' => ModelRepository::countAll(),
                    'healthy_models' => ModelRepository::countHealthy(),
                    'categories' => CategoryRepository::countAll(),
                    'requests_today' => LogRepository::countSince($startOfDay),
                    'errors_today' => LogRepository::errorCountSince($startOfDay),
                ],
                'providers' => ProviderRepository::all(),
                'dailyCounts' => LogRepository::dailyCounts(7),
                'topModels' => LogRepository::topModels(7, 5),
            ];
        }

        return $this->view('panel/dashboard', $data);
    }
}
