<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\UserRepository;
use App\Support\Str;

/** مدیریت کاربران (فقط مدیر سیستم) */
final class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'q' => $request->string('q'),
            'role' => $request->string('role'),
            'is_active' => $request->string('is_active'),
        ];
        $page = max(1, $request->int('page', 1));

        return $this->view('panel/users/index', [
            'pageTitle' => 'کاربران',
            'users' => UserRepository::paginate($filters, $page, 20),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->view('panel/users/form', [
            'pageTitle' => 'افزودن کاربر',
            'user' => null,
            'action' => url('/panel/users'),
        ]);
    }

    public function store(Request $request): Response
    {
        [$data, $errors] = $this->validateRequest($request, [
            'first_name' => 'required|min:2|max:40',
            'last_name' => 'required|min:2|max:60',
            'mobile' => 'required|mobile',
            'password' => 'required|min:8',
            'role' => 'required|in:admin,user',
            'plan' => 'required|in:free,monthly',
            'chat_daily_limit' => 'nullable|int',
            'api_daily_limit' => 'nullable|int',
        ], [
            'first_name' => 'نام',
            'last_name' => 'نام خانوادگی',
            'mobile' => 'شماره موبایل',
            'password' => 'رمز عبور',
        ]);

        if ($errors !== []) {
            return $this->failedValidation($errors, $request->all(), '/panel/users/create');
        }

        if (UserRepository::exists((string) $data['mobile'])) {
            return $this->failedValidation(['mobile' => 'این شماره موبایل قبلاً ثبت شده است.'], $request->all(), '/panel/users/create');
        }

        UserRepository::create([
            'mobile' => (string) $data['mobile'],
            'first_name' => (string) $data['first_name'],
            'last_name' => (string) $data['last_name'],
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'role' => (string) $data['role'],
            'plan' => (string) $data['plan'],
            'is_active' => $request->bool('is_active') || $request->input('is_active') === null ? 1 : 0,
            'chat_daily_limit' => (int) ($data['chat_daily_limit'] ?? 10),
            'api_daily_limit' => (int) ($data['api_daily_limit'] ?? 10),
            'font_weight' => 400,
        ]);

        return $this->success('کاربر جدید ساخته شد.', '/panel/users');
    }

    public function edit(Request $request, string $id): Response
    {
        $user = UserRepository::find((int) $id);
        if ($user === null) {
            return $this->error('کاربر یافت نشد.', '/panel/users');
        }

        return $this->view('panel/users/form', [
            'pageTitle' => 'ویرایش کاربر ' . $user['first_name'],
            'user' => $user,
            'action' => url('/panel/users/' . $user['id']),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $user = UserRepository::find((int) $id);
        if ($user === null) {
            return $this->error('کاربر یافت نشد.', '/panel/users');
        }

        [$data, $errors] = $this->validateRequest($request, [
            'first_name' => 'required|min:2|max:40',
            'last_name' => 'required|min:2|max:60',
            'mobile' => 'required|mobile',
            'password' => 'nullable|min:8',
            'role' => 'required|in:admin,user',
            'plan' => 'required|in:free,monthly',
            'chat_daily_limit' => 'nullable|int',
            'api_daily_limit' => 'nullable|int',
            'font_weight' => 'nullable|int',
        ], [
            'first_name' => 'نام',
            'last_name' => 'نام خانوادگی',
            'mobile' => 'شماره موبایل',
            'password' => 'رمز عبور',
        ]);

        if ($errors !== []) {
            return $this->failedValidation($errors, $request->all(), '/panel/users/' . $id . '/edit');
        }

        $other = UserRepository::findByMobile((string) $data['mobile']);
        if ($other !== null && (int) $other['id'] !== (int) $user['id']) {
            return $this->failedValidation(['mobile' => 'این شماره موبایل برای کاربر دیگری ثبت شده است.'], $request->all(), '/panel/users/' . $id . '/edit');
        }

        $update = [
            'first_name' => (string) $data['first_name'],
            'last_name' => (string) $data['last_name'],
            'mobile' => Str::normalizeMobile((string) $data['mobile']),
            'role' => (string) $data['role'],
            'plan' => (string) $data['plan'],
            'is_active' => $request->bool('is_active') ? 1 : 0,
            'chat_daily_limit' => (int) ($data['chat_daily_limit'] ?? $user['chat_daily_limit']),
            'api_daily_limit' => (int) ($data['api_daily_limit'] ?? $user['api_daily_limit']),
            'font_weight' => (int) ($data['font_weight'] ?? $user['font_weight']),
        ];

        if (!empty($data['password'])) {
            $update['password_hash'] = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        }

        UserRepository::update((int) $user['id'], $update);

        return $this->success('اطلاعات کاربر ذخیره شد.', '/panel/users');
    }

    public function destroy(Request $request, string $id): Response
    {
        $user = UserRepository::find((int) $id);
        if ($user === null) {
            return $this->error('کاربر یافت نشد.', '/panel/users');
        }
        if ((int) $user['id'] === (int) ($this->user()['id'] ?? 0)) {
            return $this->error('نمی‌توانید حساب خودتان را غیرفعال کنید.', '/panel/users');
        }

        UserRepository::update((int) $user['id'], ['is_active' => 0]);
        return $this->success('کاربر غیرفعال شد. لاگ‌های او حفظ می‌شود.', '/panel/users');
    }

    public function activate(Request $request, string $id): Response
    {
        $user = UserRepository::find((int) $id);
        if ($user === null) {
            return $this->error('کاربر یافت نشد.', '/panel/users');
        }
        UserRepository::update((int) $user['id'], ['is_active' => 1]);
        return $this->success('کاربر فعال شد.', '/panel/users');
    }
}
