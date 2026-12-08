<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Support\Auth;
use App\Support\Config;
use App\Support\Session;
use App\Support\Validator;
use App\Support\View;

/** کنترلر پایه با ابزارهای مشترک */
abstract class Controller
{
    /** @param array<string, mixed> $data */
    protected function view(string $template, array $data = [], string $layout = 'layouts/panel'): Response
    {
        $data += [
            'pageTitle' => Config::get('app.name'),
            'currentUser' => $this->user(),
            'old' => Session::pull('_old', []),
            'errors' => Session::pull('_errors', []),
        ];
        return Response::html(View::render($template, $data, $layout));
    }

    /** @param array<string, mixed> $data */
    protected function siteView(string $template, array $data = []): Response
    {
        return $this->view($template, $data, 'layouts/site');
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect(url($path));
    }

    /** @param array<string, mixed> $data */
    protected function json(array $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    /** @return array<string, mixed> */
    protected function user(): array
    {
        return Auth::user() ?? [];
    }

    protected function isAdmin(): bool
    {
        return Auth::isAdmin();
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }

    /**
     * @param array<string, string> $rules
     * @param array<string, string> $labels
     * @return array{0:array<string,mixed>, 1:array<string,string>}
     */
    protected function validateRequest(Request $request, array $rules, array $labels = []): array
    {
        return Validator::validate($request->all(), $rules, $labels);
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    protected function failedValidation(array $errors, array $old, string $redirectTo): Response
    {
        Session::put('_errors', $errors);
        Session::put('_old', $old);
        $this->flash('error', 'لطفاً خطاهای فرم را بررسی کنید.');
        return $this->redirect($redirectTo);
    }

    protected function success(string $message, string $redirectTo): Response
    {
        $this->flash('success', $message);
        return $this->redirect($redirectTo);
    }

    protected function error(string $message, string $redirectTo): Response
    {
        $this->flash('error', $message);
        return $this->redirect($redirectTo);
    }
}
