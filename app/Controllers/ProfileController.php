<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\UserRepository;
use App\Support\Auth;

/** پروفایل کاربر: نام و صفحه مجزای تغییر رمز عبور */
final class ProfileController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('panel/profile', [
            'pageTitle' => 'پروفایل من',
            'user' => $this->user(),
        ]);
    }

    public function update(Request $request): Response
    {
        $user = $this->user();
        [$data, $errors] = $this->validateRequest($request, [
            'first_name' => 'required|min:2|max:40',
            'last_name' => 'required|min:2|max:60',
        ], ['first_name' => 'نام', 'last_name' => 'نام خانوادگی']);

        if ($errors !== []) {
            return $this->failedValidation($errors, $request->all(), '/panel/profile');
        }

        UserRepository::update((int) $user['id'], [
            'first_name' => (string) $data['first_name'],
            'last_name' => (string) $data['last_name'],
        ]);

        Auth::resetCache();

        return $this->success('پروفایل به‌روزرسانی شد.', '/panel/profile');
    }

    public function passwordForm(Request $request): Response
    {
        return $this->view('panel/password', [
            'pageTitle' => 'تغییر رمز عبور',
        ]);
    }

    public function password(Request $request): Response
    {
        $user = $this->user();
        [$data, $errors] = $this->validateRequest($request, [
            'current_password' => 'required|min:6',
            'password' => 'required|min:8|confirmed',
        ], ['current_password' => 'رمز فعلی', 'password' => 'رمز جدید']);

        if ($errors !== []) {
            return $this->failedValidation($errors, [], '/panel/password');
        }

        if (!password_verify((string) $data['current_password'], (string) $user['password_hash'])) {
            return $this->failedValidation(['current_password' => 'رمز عبور فعلی صحیح نیست.'], [], '/panel/password');
        }

        UserRepository::update((int) $user['id'], [
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
        ]);

        return $this->success('رمز عبور تغییر کرد.', '/panel/password');
    }
}
