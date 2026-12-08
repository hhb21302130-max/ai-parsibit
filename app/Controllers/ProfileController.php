<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Repositories\ApiKeyRepository;
use App\Repositories\UserRepository;
use App\Services\QuotaService;
use App\Support\Auth;
use App\Support\Settings;

/** پروفایل کاربر: نام، وزن فونت و تغییر رمز عبور */
final class ProfileController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->user();

        return $this->view('panel/profile', [
            'pageTitle' => 'پروفایل من',
            'user' => $user,
            'weights' => $this->allowedWeights(),
            'tokensCount' => ApiKeyRepository::activeCount((int) $user['id']),
            'usage' => QuotaService::summary($user),
        ]);
    }

    public function update(Request $request): Response
    {
        $user = $this->user();
        [$data, $errors] = $this->validateRequest($request, [
            'first_name' => 'required|min:2|max:40',
            'last_name' => 'required|min:2|max:60',
        ], ['first_name' => 'نام', 'last_name' => 'نام خانوادگی']);

        $weight = $request->int('font_weight', (int) $user['font_weight']);
        if (!in_array($weight, $this->allowedWeights(), true)) {
            $errors['font_weight'] = 'وزن فونت انتخاب‌شده مجاز نیست.';
        }

        if ($errors !== []) {
            return $this->failedValidation($errors, $request->all(), '/panel/profile');
        }

        UserRepository::update((int) $user['id'], [
            'first_name' => (string) $data['first_name'],
            'last_name' => (string) $data['last_name'],
            'font_weight' => $weight,
        ]);

        Auth::resetCache();

        return $this->success('پروفایل به‌روزرسانی شد.', '/panel/profile');
    }

    public function password(Request $request): Response
    {
        $user = $this->user();
        [$data, $errors] = $this->validateRequest($request, [
            'current_password' => 'required|min:6',
            'password' => 'required|min:8|confirmed',
        ], ['current_password' => 'رمز فعلی', 'password' => 'رمز جدید']);

        if ($errors !== []) {
            return $this->failedValidation($errors, [], '/panel/profile');
        }

        if (!password_verify((string) $data['current_password'], (string) $user['password_hash'])) {
            return $this->failedValidation(['current_password' => 'رمز عبور فعلی صحیح نیست.'], [], '/panel/profile');
        }

        UserRepository::update((int) $user['id'], [
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
        ]);

        return $this->success('رمز عبور تغییر کرد.', '/panel/profile');
    }

    /** @return list<int> */
    private function allowedWeights(): array
    {
        $weights = Settings::intList('allowed_font_weights', [300, 400, 500, 600, 700]);
        $weights = array_values(array_filter($weights, static fn (int $w): bool => $w >= 100 && $w <= 900));
        return $weights === [] ? [400] : $weights;
    }
}
