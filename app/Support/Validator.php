<?php

declare(strict_types=1);

namespace App\Support;

/**
 * اعتبارسنجی سبک فرم‌ها.
 *
 * نمونه:
 * [$data, $errors] = Validator::validate($request->all(), [
 *     'mobile' => 'required|mobile',
 *     'password' => 'required|min:8',
 * ]);
 */
final class Validator
{
    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $rules
     * @param array<string, string> $labels
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public static function validate(array $input, array $rules, array $labels = []): array
    {
        $data = [];
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $label = $labels[$field] ?? $field;
            $raw = $input[$field] ?? null;
            $value = is_string($raw) ? trim(Str::toLatinDigits($raw)) : $raw;
            $ruleList = explode('|', $ruleString);
            $isNullable = in_array('nullable', $ruleList, true);
            $isEmpty = $value === null || $value === '' || (is_array($value) && $value === []);

            if ($isEmpty) {
                if (in_array('required', $ruleList, true)) {
                    $errors[$field] = $label . ' الزامی است.';
                }
                $data[$field] = $isNullable ? null : (is_string($value) ? '' : $value);
                continue;
            }

            foreach ($ruleList as $rule) {
                if ($rule === '' || $rule === 'required' || $rule === 'nullable') {
                    continue;
                }
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $message = self::apply((string) $name, $param, $value, $label, $field, $input);
                if ($message !== null) {
                    $errors[$field] = $message;
                    break;
                }
            }

            $data[$field] = self::cast($field, $value, $ruleList);
        }

        return [$data, $errors];
    }

    /** @param array<string, mixed> $input */
    private static function apply(string $name, ?string $param, mixed $value, string $label, string $field, array $input): ?string
    {
        $stringValue = is_scalar($value) ? (string) $value : '';

        return match ($name) {
            'string' => is_string($value) ? null : $label . ' باید متن باشد.',
            'int', 'integer' => preg_match('/^-?\d+$/', $stringValue) === 1 ? null : $label . ' باید عدد صحیح باشد.',
            'numeric' => is_numeric($stringValue) ? null : $label . ' باید عدد باشد.',
            'min' => mb_strlen($stringValue) >= (int) $param ? null : $label . ' باید حداقل ' . fa_digits((string) $param) . ' کاراکتر باشد.',
            'max' => mb_strlen($stringValue) <= (int) $param ? null : $label . ' باید حداکثر ' . fa_digits((string) $param) . ' کاراکتر باشد.',
            'between' => self::between($stringValue, $param) ? null : $label . ' خارج از محدوده مجاز است.',
            'in' => in_array($stringValue, explode(',', (string) $param), true) ? null : $label . ' مقدار معتبری ندارد.',
            'same' => ((string) ($input[$param] ?? '')) === $stringValue ? null : $label . ' با ' . $param . ' مطابقت ندارد.',
            'confirmed' => ((string) ($input[$field . '_confirmation'] ?? '')) === $stringValue ? null : 'تکرار ' . $label . ' مطابقت ندارد.',
            'email' => filter_var($stringValue, FILTER_VALIDATE_EMAIL) !== false ? null : $label . ' معتبر نیست.',
            'mobile' => self::mobileError($stringValue),
            'strong_password' => self::strongPasswordError($stringValue, $label),
            'url' => filter_var($stringValue, FILTER_VALIDATE_URL) !== false ? null : $label . ' باید یک آدرس معتبر باشد.',
            'alpha_dash' => preg_match('/^[a-zA-Z0-9\-_]+$/', $stringValue) === 1 ? null : $label . ' فقط می‌تواند شامل حروف انگلیسی، عدد، خط تیره و آندرلاین باشد.',
            'slug' => preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $stringValue) === 1 ? null : $label . ' باید با حروف کوچک انگلیسی و خط تیره باشد.',
            'date' => strtotime($stringValue) !== false ? null : $label . ' تاریخ معتبری نیست.',
            default => null,
        };
    }


    private static function mobileError(string $value): ?string
    {
        $mobile = str_replace([' ', '-', '(', ')', '+'], '', $value);
        if (preg_match('/^09\d{9}$/', $mobile) !== 1) {
            return 'شماره موبایل اشتباهه؛ باید ۱۱ رقم و با ۰۹ شروع شود.';
        }
        if (preg_match('/^09(\d)\1{8}$/', $mobile) === 1) {
            return 'شماره موبایل اشتباهه؛ رقم‌های تکراری مجاز نیست.';
        }
        return null;
    }

    private static function strongPasswordError(string $value, string $label): ?string
    {
        if (mb_strlen($value) < 8) {
            return $label . ' باید حداقل ' . fa_digits('8') . ' کاراکتر باشد.';
        }
        if (preg_match('/[a-z]/', $value) !== 1 || preg_match('/[A-Z]/', $value) !== 1) {
            return $label . ' باید شامل حروف بزرگ و کوچک انگلیسی باشد.';
        }
        if (preg_match('/[!@#$%^&*()_\-+=\[\]{};\':"\\|,.<>\/?`~]/', $value) !== 1) {
            return $label . ' باید شامل یک کاراکتر ویژه باشد.';
        }
        return null;
    }

    private static function between(string $value, ?string $param): bool
    {
        $parts = explode(',', (string) $param);
        if (count($parts) !== 2) {
            return true;
        }
        $number = is_numeric($value) ? (float) $value : mb_strlen($value);
        return $number >= (float) $parts[0] && $number <= (float) $parts[1];
    }

    /** @param list<string> $rules */
    private static function cast(string $field, mixed $value, array $rules): mixed
    {
        if (in_array('int', $rules, true) || in_array('integer', $rules, true)) {
            return (int) $value;
        }
        if (in_array('bool', $rules, true)) {
            return in_array((string) $value, ['1', 'on', 'true', 'yes'], true) ? 1 : 0;
        }
        if (in_array('array', $rules, true)) {
            return is_array($value) ? $value : [$value];
        }
        return $value;
    }
}
