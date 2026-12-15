<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;

/** مسیرهای کوتاه سازگار (مثل /dashboard) که به مسیرهای اصلی پنل هدایت می‌شوند */
final class RedirectController extends Controller
{
    public function dashboard(Request $request): Response
    {
        return Response::redirect(url('/panel'));
    }

    public function chat(Request $request): Response
    {
        return Response::redirect(url('/panel/chat'));
    }

    public function api(Request $request): Response
    {
        return Response::redirect(url('/panel/api'));
    }

    public function sites(Request $request): Response
    {
        return Response::redirect(url('/panel/providers'));
    }

    public function models(Request $request): Response
    {
        return Response::redirect(url('/panel/models'));
    }

    public function quotas(Request $request): Response
    {
        return Response::redirect(url('/panel/quota'));
    }

    public function logs(Request $request): Response
    {
        return Response::redirect(url('/panel/logs'));
    }

    public function users(Request $request): Response
    {
        return Response::redirect(url('/panel/users'));
    }

    public function settings(Request $request): Response
    {
        return Response::redirect(url('/panel/settings'));
    }
}
