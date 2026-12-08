<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Support\Config;
use App\Support\Settings;

/** تنظیمات سامانه (مدیر سیستم) */
final class SettingController extends Controller
{
    public function index(Request $request): Response
    {
        $schema = (array) Config::get('settings.schema', []);
        $values = Settings::all();

        return $this->view('panel/settings', [
            'pageTitle' => 'تنظیمات سامانه',
            'schema' => $schema,
            'values' => $values,
        ]);
    }

    public function update(Request $request): Response
    {
        $schema = (array) Config::get('settings.schema', []);
        $saved = 0;

        foreach ($schema as $group) {
            foreach ((array) ($group['items'] ?? []) as $key => $definition) {
                $type = (string) ($definition['type'] ?? 'text');

                if ($type === 'toggle') {
                    Settings::set((string) $key, $request->bool((string) $key) ? '1' : '0');
                    $saved++;
                    continue;
                }

                $value = $request->input((string) $key);
                if ($value === null) {
                    continue;
                }
                $value = trim((string) $value);

                if ($type === 'number' && !is_numeric($value)) {
                    return $this->error('مقدار «' . ($definition['label'] ?? $key) . '» باید عدد باشد.', '/panel/settings');
                }
                if (isset($definition['min']) && (float) $value < (float) $definition['min']) {
                    return $this->error('مقدار «' . ($definition['label'] ?? $key) . '» کمتر از حد مجاز است.', '/panel/settings');
                }
                if (isset($definition['max']) && (float) $value > (float) $definition['max']) {
                    return $this->error('مقدار «' . ($definition['label'] ?? $key) . '» بیشتر از حد مجاز است.', '/panel/settings');
                }

                Settings::set((string) $key, $value);
                $saved++;
            }
        }

        Settings::forgetCache();

        return $this->success('تنظیمات ذخیره شد (' . fa_digits((string) $saved) . ' مورد).', '/panel/settings');
    }
}
