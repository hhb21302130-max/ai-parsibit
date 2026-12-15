<?php

declare(strict_types=1);

use App\Controllers\ApiTokenController;
use App\Controllers\AuthController;
use App\Controllers\CategoryController;
use App\Controllers\ChatController;
use App\Controllers\DashboardController;
use App\Controllers\LogController;
use App\Controllers\ModelController;
use App\Controllers\ProfileController;
use App\Controllers\RedirectController;
use App\Controllers\ProviderController;
use App\Controllers\QuotaController;
use App\Controllers\SettingController;
use App\Controllers\SiteController;
use App\Controllers\UserController;
use App\Controllers\V1Controller;
use App\Http\Router;

/**
 * تعریف مسیرها
 * middleware: auth | guest | admin | csrf
 * options: stateless (بدون session — برای API)
 */
return static function (Router $router): void {
    // ---------- سایت اصلی ----------
    $router->get('/', [SiteController::class, 'home']);
    $router->get('/health', [SiteController::class, 'health'], [], ['stateless' => true]);

    // ---------- احراز هویت ----------
    $router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
    $router->post('/login', [AuthController::class, 'login'], ['guest', 'csrf']);
    $router->get('/register', [AuthController::class, 'redirectRegister'], ['guest']);
    $router->post('/register', [AuthController::class, 'login'], ['guest', 'csrf']);
    $router->post('/logout', [AuthController::class, 'logout'], ['auth', 'csrf']);

    // ---------- پنل کاربری ----------
    $router->get('/panel', [DashboardController::class, 'index'], ['auth']);

    // مسیرهای کوتاه سازگار
    $router->get('/dashboard', [RedirectController::class, 'dashboard'], ['auth']);
    $router->get('/chat', [RedirectController::class, 'chat'], ['auth']);
    $router->get('/api', [RedirectController::class, 'api'], ['auth']);
    $router->get('/sites', [RedirectController::class, 'sites'], ['auth', 'admin']);
    $router->get('/models', [RedirectController::class, 'models'], ['auth', 'admin']);
    $router->get('/logs', [RedirectController::class, 'logs'], ['auth', 'admin']);
    $router->get('/users', [RedirectController::class, 'users'], ['auth', 'admin']);
    $router->get('/settings', [RedirectController::class, 'settings'], ['auth', 'admin']);
    $router->get('/quotas', [RedirectController::class, 'quotas'], ['auth', 'admin']);

    $router->get('/panel/chat', [ChatController::class, 'index'], ['auth']);
    $router->post('/panel/chat/send', [ChatController::class, 'send'], ['auth', 'csrf']);

    $router->get('/panel/api', [ApiTokenController::class, 'index'], ['auth']);
    $router->post('/panel/api/tokens', [ApiTokenController::class, 'store'], ['auth', 'csrf']);
    $router->post('/panel/api/tokens/{id}/revoke', [ApiTokenController::class, 'revoke'], ['auth', 'csrf']);

    $router->get('/panel/profile', [ProfileController::class, 'index'], ['auth']);
    $router->post('/panel/profile', [ProfileController::class, 'update'], ['auth', 'csrf']);
    $router->get('/panel/password', [ProfileController::class, 'passwordForm'], ['auth']);
    $router->post('/panel/password', [ProfileController::class, 'password'], ['auth', 'csrf']);

    // ---------- مدیریت: سرویس‌دهنده‌ها ----------
    $router->get('/panel/providers', [ProviderController::class, 'index'], ['auth', 'admin']);
    $router->get('/panel/providers/import', [ProviderController::class, 'importForm'], ['auth', 'admin']);
    $router->post('/panel/providers/import', [ProviderController::class, 'importStore'], ['auth', 'admin', 'csrf']);
    $router->get('/panel/providers/create', [ProviderController::class, 'create'], ['auth', 'admin']);
    $router->post('/panel/providers', [ProviderController::class, 'store'], ['auth', 'admin', 'csrf']);
    $router->get('/panel/providers/{id}/edit', [ProviderController::class, 'edit'], ['auth', 'admin']);
    $router->post('/panel/providers/{id}', [ProviderController::class, 'update'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/providers/{id}/delete', [ProviderController::class, 'destroy'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/providers/{id}/test', [ProviderController::class, 'test'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/providers/{id}/keys', [ProviderController::class, 'storeKey'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/providers/{id}/keys/{keyId}/toggle', [ProviderController::class, 'toggleKey'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/providers/{id}/keys/{keyId}/reset', [ProviderController::class, 'resetKey'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/providers/{id}/keys/{keyId}/delete', [ProviderController::class, 'destroyKey'], ['auth', 'admin', 'csrf']);

    // ---------- مدیریت: مدل‌ها ----------
    $router->get('/panel/models', [ModelController::class, 'index'], ['auth', 'admin']);
    $router->get('/panel/models/create', [ModelController::class, 'create'], ['auth', 'admin']);
    $router->post('/panel/models', [ModelController::class, 'store'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/models/refresh-catalog', [ModelController::class, 'refreshCatalog'], ['auth', 'admin', 'csrf']);
    $router->get('/panel/models/{id}/edit', [ModelController::class, 'edit'], ['auth', 'admin']);
    $router->post('/panel/models/{id}', [ModelController::class, 'update'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/models/{id}/delete', [ModelController::class, 'destroy'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/models/{id}/test', [ModelController::class, 'test'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/models/{id}/reset', [ModelController::class, 'reset'], ['auth', 'admin', 'csrf']);

    // ---------- مدیریت: دسته‌ها ----------
    $router->get('/panel/categories', [CategoryController::class, 'index'], ['auth', 'admin']);
    $router->get('/panel/categories/create', [CategoryController::class, 'create'], ['auth', 'admin']);
    $router->post('/panel/categories', [CategoryController::class, 'store'], ['auth', 'admin', 'csrf']);
    $router->get('/panel/categories/{id}/edit', [CategoryController::class, 'edit'], ['auth', 'admin']);
    $router->post('/panel/categories/{id}', [CategoryController::class, 'update'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/categories/{id}/delete', [CategoryController::class, 'destroy'], ['auth', 'admin', 'csrf']);

    // ---------- مدیریت: سهمیه و مصرف ----------
    $router->get('/panel/quota', [QuotaController::class, 'index'], ['auth', 'admin']);

    // ---------- مدیریت: لاگ‌ها و کاربران ----------
    $router->get('/panel/logs', [LogController::class, 'index'], ['auth', 'admin']);
    $router->get('/panel/logs/{id}', [LogController::class, 'show'], ['auth', 'admin']);

    $router->get('/panel/users', [UserController::class, 'index'], ['auth', 'admin']);
    $router->get('/panel/users/create', [UserController::class, 'create'], ['auth', 'admin']);
    $router->post('/panel/users', [UserController::class, 'store'], ['auth', 'admin', 'csrf']);
    $router->get('/panel/users/{id}/edit', [UserController::class, 'edit'], ['auth', 'admin']);
    $router->post('/panel/users/{id}', [UserController::class, 'update'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/users/{id}/delete', [UserController::class, 'destroy'], ['auth', 'admin', 'csrf']);
    $router->post('/panel/users/{id}/activate', [UserController::class, 'activate'], ['auth', 'admin', 'csrf']);

    // ---------- مدیریت: تنظیمات ----------
    $router->get('/panel/settings', [SettingController::class, 'index'], ['auth', 'admin']);
    $router->post('/panel/settings', [SettingController::class, 'update'], ['auth', 'admin', 'csrf']);

    // ---------- API استاندارد ----------
    $router->add(['GET', 'POST'], '/v1/chat/completions', [V1Controller::class, 'chatCompletions'], [], ['stateless' => true]);
    $router->get('/v1/models', [V1Controller::class, 'models'], [], ['stateless' => true]);
    $router->add('OPTIONS', '/v1/{any}', [V1Controller::class, 'options'], [], ['stateless' => true]);

    // نسخه با پیشوند /api برای نصب‌های زیرمسیر
    $router->add(['GET', 'POST'], '/api/v1/chat/completions', [V1Controller::class, 'chatCompletions'], [], ['stateless' => true]);
    $router->get('/api/v1/models', [V1Controller::class, 'models'], [], ['stateless' => true]);
    $router->add('OPTIONS', '/api/v1/{any}', [V1Controller::class, 'options'], [], ['stateless' => true]);
};
