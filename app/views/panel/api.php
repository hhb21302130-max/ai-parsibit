<?php
/**
 * API من: کلیدها، مدل‌ها و یک نمونه کد PHP جامع
 * @var array<int, array<string, mixed>> $tokens
 * @var array<int, array<string, mixed>> $categories
 * @var array<int, array<string, mixed>> $directModels
 * @var string $baseUrl
 * @var int|null $apiLimit
 * @var int $apiUsed
 * @var array<int, array<string, mixed>> $recentLogs
 * @var bool $allowDirect
 */
use App\Support\View;

$firstCategory = (string) ($categories[0]['slug'] ?? 'parsibit-auto');
$firstDirect = (string) ($directModels[0]['model_code'] ?? 'openai/gpt-oss-120b');

$phpTemplate = <<<'PHP'
<?php
declare(strict_types=1);

/**
 * نمونهٔ کامل اتصال به API پارسی‌بیت
 *
 * مدل آماده: {{VIRTUAL_MODEL}}
 * مدل مستقیم: {{DIRECT_MODEL}} (اگر دسترسی مستقیم روشن باشد)
 *
 * این فایل را در هر سایت PHP که cURL دارد استفاده کن.
 */

const PARSIBIT_BASE_URL = '{{BASE_URL}}';
const PARSIBIT_API_KEY = 'YOUR_API_KEY';

/**
 * @param array<string, mixed> $payload
 * @return array<string, mixed>
 */
function parsibitRequest(string $path, array $payload, bool $stream = false, ?callable $onText = null): array
{
    $url = rtrim(PARSIBIT_BASE_URL, '/') . $path;
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('ساخت JSON درخواست ناموفق بود.');
    }

    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('cURL در دسترس نیست.');
    }

    $body = '';
    $streamError = '';
    $options = [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . PARSIBIT_API_KEY,
            'Content-Type: application/json',
            'Accept: ' . ($stream ? 'text/event-stream' : 'application/json'),
        ],
        CURLOPT_POSTFIELDS => $json,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 180,
    ];

    if ($stream) {
        $buffer = '';
        $options[CURLOPT_RETURNTRANSFER] = false;
        $options[CURLOPT_WRITEFUNCTION] = static function ($curl, string $chunk) use (&$buffer, &$body, &$streamError, $onText): int {
            $body .= $chunk;
            $buffer .= str_replace("\r\n", "\n", $chunk);

            while (($position = strpos($buffer, "\n\n")) !== false) {
                $block = substr($buffer, 0, $position);
                $buffer = substr($buffer, $position + 2);

                foreach (explode("\n", $block) as $line) {
                    $line = trim($line);
                    if (strpos($line, 'data:') !== 0) {
                        continue;
                    }
                    $data = trim(substr($line, 5));
                    if ($data === '' || $data === '[DONE]') {
                        continue;
                    }
                    $event = json_decode($data, true);
                    if (!is_array($event)) {
                        continue;
                    }
                    if (isset($event['error']['message'])) {
                        $streamError = (string) $event['error']['message'];
                        return 0;
                    }
                    $text = $event['choices'][0]['delta']['content'] ?? '';
                    if ($text !== '' && $onText !== null) {
                        $onText((string) $text);
                    }
                }
            }

            return strlen($chunk);
        };
    } else {
        $options[CURLOPT_RETURNTRANSFER] = true;
    }

    curl_setopt_array($ch, $options);
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($streamError !== '') {
        throw new RuntimeException('خطای استریم: ' . $streamError);
    }
    if ($raw === false) {
        throw new RuntimeException('خطای اتصال: ' . $curlError);
    }
    if (!$stream) {
        $body = (string) $raw;
    }
    if ($status < 200 || $status >= 300) {
        $decoded = json_decode($body, true);
        $message = is_array($decoded) && isset($decoded['error']['message'])
            ? (string) $decoded['error']['message']
            : strip_tags($body);
        throw new RuntimeException('HTTP ' . $status . ': ' . $message);
    }
    if ($stream) {
        return ['ok' => true];
    }

    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('پاسخ JSON معتبر نبود.');
    }

    return $decoded;
}

/**
 * @param array<int, array{role: string, content: string}> $messages
 * @param array<string, mixed> $options
 * @return array<string, mixed>
 */
function parsibitChat(array $messages, string $model = '{{VIRTUAL_MODEL}}', bool $stream = false, ?callable $onText = null, array $options = []): array
{
    $payload = array_merge([
        'model' => $model,
        'messages' => $messages,
        'stream' => $stream,
        'max_tokens' => 1024,
    ], $options);

    $response = parsibitRequest('/chat/completions', $payload, $stream, $onText);
    if ($stream) {
        return $response;
    }

    return [
        'content' => (string) ($response['choices'][0]['message']['content'] ?? ''),
        'usage' => (array) ($response['usage'] ?? []),
        'provider' => $response['provider'] ?? null,
    ];
}

// ۱) مدل آماده: خودش بین مدل‌های سالم انتخاب می‌کند
$answer = parsibitChat([
    ['role' => 'system', 'content' => 'کوتاه و فارسی پاسخ بده.'],
    ['role' => 'user', 'content' => 'سلام! خودت را معرفی کن.'],
]);
echo $answer['content'] . PHP_EOL;

// ۲) مدل مستقیم: فقط وقتی دسترسی مستقیم روشن باشد
try {
    $direct = parsibitChat(
        [['role' => 'user', 'content' => 'یک تابع PHP برای جمع دو عدد بنویس.']],
        '{{DIRECT_MODEL}}',
        false,
        null,
        ['max_tokens' => 512, 'temperature' => 0.3]
    );
    echo $direct['content'] . PHP_EOL;
} catch (RuntimeException $error) {
    echo 'مدل مستقیم در دسترس نبود: ' . $error->getMessage() . PHP_EOL;
}

// ۳) پاسخ استریم: متن به‌محض رسیدن چاپ می‌شود
parsibitChat(
    [['role' => 'user', 'content' => 'یک شعر کوتاه فارسی بنویس.']],
    '{{VIRTUAL_MODEL}}',
    true,
    static function (string $text): void {
        echo $text;
        @flush();
    }
);
PHP;

$phpSample = str_replace(
    ['{{BASE_URL}}', '{{VIRTUAL_MODEL}}', '{{DIRECT_MODEL}}'],
    [$baseUrl, $firstCategory, $firstDirect],
    $phpTemplate
);
?>
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-black">API من</h1>
            <p class="mt-1 text-xs leading-6 text-black">یک کلید، یک آدرس و یک نمونه کد PHP برای اتصال از هر سایت.</p>
        </div>
        <a href="#tokens" class="pb-btn-ghost !py-2 text-xs">کلیدهای من</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-[1.4fr_0.6fr]">
        <div class="pb-stat">
            <span class="pb-stat-label">آدرس پایه (Base URL)</span>
            <div class="mt-1 flex items-center gap-2">
                <code dir="ltr" class="min-w-0 flex-1 overflow-x-auto text-left text-sm text-black"><?= e($baseUrl) ?></code>
                <button type="button" class="pb-icon-btn" data-copy-value="<?= e($baseUrl) ?>" title="کپی آدرس" aria-label="کپی آدرس">
                    <?= View::capture('components/icon', ['name' => 'copy', 'size' => 15]) ?>
                </button>
            </div>
            <p class="mt-1 text-[10px] text-black">مسیر چت: <code dir="ltr" class="text-brand-700">/v1/chat/completions</code></p>
        </div>
        <div class="pb-stat">
            <span class="pb-stat-label">سهمیه API امروز</span>
            <span class="pb-stat-value"><?= $apiLimit === null ? 'نامحدود' : fa_digits((string) max(0, $apiLimit - $apiUsed)) ?></span>
            <span class="text-[11px] text-black">
                <?= $apiLimit === null ? 'بدون محدودیت' : 'از ' . fa_digits((string) $apiLimit) . ' درخواست' ?>
            </span>
        </div>
    </div>

    <section id="tokens" class="pb-card scroll-mt-24">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-black">کلیدهای API من</h2>
                <p class="mt-0.5 text-[11px] text-black">با آیکن چشم نمایش بده یا کپی کن.</p>
            </div>
            <span class="text-[11px] text-black">حداکثر ۵ کلید فعال</span>
        </div>

        <div class="pb-scroll-x">
            <table class="pb-table">
                <thead>
                <tr>
                    <th>نام</th>
                    <th>کلید</th>
                    <th>آخرین استفاده</th>
                    <th>وضعیت</th>
                    <th class="text-left">عملیات</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($tokens === []): ?>
                    <tr><td colspan="5" class="py-8 text-center text-xs text-black">هنوز کلیدی نساخته‌ای.</td></tr>
                <?php endif; ?>
                <?php foreach ($tokens as $token): ?>
                    <?php
                    $plain = is_string($token['plain_token'] ?? null) ? (string) $token['plain_token'] : null;
                    $masked = (string) $token['token_prefix'] . '…';
                    ?>
                    <tr data-token-row>
                        <td class="text-xs font-medium text-black"><?= e($token['name']) ?></td>
                        <td>
                            <?php if ($plain !== null): ?>
                                <div class="flex items-center gap-1.5">
                                    <code dir="ltr" class="inline-block max-w-56 overflow-x-auto align-middle text-left text-[11px] text-black"
                                          data-token-value data-token-full="<?= e($plain) ?>" data-token-masked="<?= e($masked) ?>" data-revealed="0"><?= e($masked) ?></code>
                                    <button type="button" class="pb-icon-btn" data-token-toggle aria-pressed="false" title="نمایش کلید" aria-label="نمایش کلید">
                                        <?= View::capture('components/icon', ['name' => 'eye', 'size' => 14]) ?>
                                    </button>
                                    <button type="button" class="pb-icon-btn" data-copy-value="<?= e($plain) ?>" title="کپی کلید" aria-label="کپی کلید">
                                        <?= View::capture('components/icon', ['name' => 'copy', 'size' => 14]) ?>
                                    </button>
                                </div>
                            <?php else: ?>
                                <code dir="ltr" class="text-[11px] text-black"><?= e($masked) ?></code>
                                <p class="mt-1 text-[10px] text-black">کلید قدیمی است؛ برای نمایش کامل یک کلید جدید بساز.</p>
                            <?php endif; ?>
                        </td>
                        <td class="whitespace-nowrap text-[11px] text-black"><?= $token['last_used_at'] ? e(jdatetime((string) $token['last_used_at'])) : '—' ?></td>
                        <td>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] <?= (int) $token['is_active'] === 1 ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-gray-200 bg-gray-50 text-black' ?>">
                                <?= (int) $token['is_active'] === 1 ? 'فعال' : 'غیرفعال' ?>
                            </span>
                        </td>
                        <td class="text-left">
                            <?php if ((int) $token['is_active'] === 1): ?>
                                <form method="post" action="<?= e(url('/panel/api/tokens/' . $token['id'] . '/revoke')) ?>"
                                      onsubmit="return confirm('این کلید غیرفعال شود؟ درخواست‌های آن متوقف می‌شوند.');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="pb-icon-btn-danger" title="غیرفعال‌سازی" aria-label="غیرفعال‌سازی">
                                        <?= View::capture('components/icon', ['name' => 'trash', 'size' => 15]) ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form method="post" action="<?= e(url('/panel/api/tokens')) ?>" class="flex flex-wrap items-end gap-2 border-t border-gray-100 px-5 py-4">
            <?= csrf_field() ?>
            <div class="min-w-44 flex-1">
                <label class="pb-label" for="token-name">نام کلید جدید</label>
                <input id="token-name" name="name" class="pb-input" placeholder="مثلاً اپلیکیشن موبایل" maxlength="60">
            </div>
            <button type="submit" class="pb-btn-primary">
                <?= View::capture('components/icon', ['name' => 'plus', 'size' => 16]) ?>
                ساخت کلید
            </button>
        </form>
    </section>

    <section id="models" class="pb-card p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-black">مدل‌ها</h2>
                <p class="mt-1 text-[11px] leading-6 text-black">در فیلد <code dir="ltr" class="text-brand-700">model</code> یکی از شناسه‌های زیر را بگذار.</p>
            </div>
            <span class="rounded-full border px-2 py-0.5 text-[10px] <?= $allowDirect ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-gray-200 bg-gray-50 text-black' ?>">
                <?= $allowDirect ? 'دسترسی مستقیم فعال' : 'دسترسی مستقیم خاموش' ?>
            </span>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <p class="text-[11px] font-medium text-black">مدل‌های آماده پارسی‌بیت</p>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    <?php foreach ($categories as $category): ?>
                        <span class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-1 text-[10px] text-black">
                            <bdi dir="ltr" class="text-brand-700"><?= e($category['slug']) ?></bdi>
                            <span class="text-black"> · <?= e($category['name_fa']) ?></span>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <p class="text-[11px] font-medium text-black">مدل‌های مستقیم</p>
                <?php if ($allowDirect): ?>
                    <div class="mt-2 flex max-h-32 flex-wrap gap-1.5 overflow-y-auto">
                        <?php foreach ($directModels as $model): ?>
                            <code dir="ltr" class="rounded-lg border border-gray-200 bg-white px-2 py-1 text-[10px] text-black"
                                  title="<?= e($model['provider_name']) ?>"><?= e($model['model_code']) ?></code>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="mt-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-[11px] leading-6 text-black">
                        دسترسی مستقیم خاموش است. برای استفاده از کد واقعی مدل، مدیر باید آن را در تنظیمات روشن کند.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section id="sample" class="scroll-mt-24">
        <details class="pb-card overflow-hidden" data-php-sample>
            <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3 px-5 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-black">نمونه کد PHP جامع</h2>
                    <p class="mt-1 text-[11px] text-black">مدل آماده، مدل مستقیم و پاسخ استریم — آماده برای هر سایت PHP.</p>
                </div>
                <span class="pb-btn-soft !px-3 !py-1.5 text-[10px]">باز کردن کد</span>
            </summary>
            <div class="border-t border-gray-100 p-4">
                <div class="mb-2 flex justify-end">
                    <button type="button" class="pb-btn-ghost !px-3 !py-1.5 text-[10px]" data-copy-target="php-sample">
                        <?= View::capture('components/icon', ['name' => 'copy', 'size' => 14]) ?>
                        کپی کد
                    </button>
                </div>
                <pre dir="ltr" class="max-h-[32rem] overflow-auto rounded-xl border border-gray-200 bg-gray-50 p-4 text-left text-[11px] leading-6 text-black"><code id="php-sample"><?= e($phpSample) ?></code></pre>
            </div>
        </details>
    </section>

    <details class="pb-card p-4">
        <summary class="cursor-pointer text-xs font-medium text-black">آخرین درخواست‌های API</summary>
        <div class="mt-3 overflow-x-auto">
            <table class="pb-table">
                <thead>
                <tr>
                    <th>زمان</th>
                    <th>مدل</th>
                    <th>وضعیت</th>
                    <th>توکن</th>
                    <th>مدت</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($recentLogs === []): ?>
                    <tr><td colspan="5" class="py-6 text-center text-xs text-black">درخواستی ثبت نشده است.</td></tr>
                <?php endif; ?>
                <?php foreach ($recentLogs as $log): ?>
                    <tr>
                        <td class="whitespace-nowrap text-xs text-black"><?= e(jdatetime((string) $log['created_at'])) ?></td>
                        <td><code dir="ltr" class="text-[11px] text-black"><?= e((string) $log['model_code']) ?></code></td>
                        <td>
                            <span class="inline-flex items-center gap-1 rounded-full border border-gray-200 bg-white px-2 py-0.5 text-[10px] text-black">
                                <span class="size-1.5 rounded-full <?= $log['status'] === 'success' ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                                <?= $log['status'] === 'success' ? 'موفق' : 'خطا' ?>
                            </span>
                        </td>
                        <td class="text-xs text-black"><?= fa_digits((string) ((int) $log['prompt_tokens'] + (int) $log['completion_tokens'])) ?></td>
                        <td class="text-xs text-black"><?= fa_digits((string) $log['duration_ms']) ?> ms</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
</div>
