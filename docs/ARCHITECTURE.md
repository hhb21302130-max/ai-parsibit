# معماری پارسی بیت

**نسخه:** ۱.۰ · **تاریخ:** ۱۷ آذر ۱۴۰۵

این سند توضیح می‌دهد یک درخواست از مرورگر یا کلاینت OpenAI تا پاسخ نهایی چگونه حرکت می‌کند، چه اجزایی درگیرند و چرا این تصمیم‌ها گرفته شده‌اند. برای قواعد رفتاری به `PROJECT_PRINCIPLES.md` و برای قرارداد API به `API.md` مراجعه کنید.

---

## نمای کلی

```
                 ┌────────────────────────────┐
   مرورگر ──────▶│ public/index.php           │
   کلاینت API ──▶│  └─ app/bootstrap.php      │
                 │      └─ Http\Kernel       │
                 └─────────────┬──────────────┘
                               │
              ┌────────────────┼─────────────────┐
              ▼                ▼                 ▼
      Site/Auth/Panel     /v1/* (API)      پنل مدیریت
      Controller          V1Controller     (CRUD)
              │                │
              ▼                ▼
        Repositories     GatewayService
        (PDO)                 │
              │        ┌──────┼─────────┐
              │        ▼      ▼         ▼
              │   RoutingEngine Health  AdapterFactory
              │        │      Manager      │
              │        ▼                 ▼
              │   candidates         Providers (HTTP)
              ▼
          SQLite / MySQL
```

هیچ فریم‌ورکی در مسیر نیست: `Kernel` مسیر را تطبیق می‌دهد، میان‌افزارها (auth/guest/admin/csrf) اجرا می‌شوند، کنترلر ساخته می‌شود و خروجی به `Response` تبدیل می‌شود. برای API، `V1Controller` احراز هویت کلید را انجام می‌دهد و `GatewayService` باقی کار را.

---

## اجزای اصلی

| مسیر | مسئولیت |
|---|---|
| `app/bootstrap.php` | اتولودر، بارگذاری `.env`/config، منطقه زمانی، هدرهای امنیتی، ساخت پوشه‌ها |
| `app/Http/Kernel.php` | تطبیق مسیر، میان‌افزار، تبدیل استثنا به پاسخ HTML/JSON |
| `app/Http/Router.php` | مسیرهای `{param}` و متدهای چندگانه (`GET|POST`) |
| `app/Http/Request.php` | ورودی مستقل از گلوبال‌ها (JSON، هدر، bearer، IP) |
| `app/Http/StreamedResponse.php` | پاسخ SSE با callback تعویق‌شده |
| `app/Support/Db.php` | PDO، placeholder، بک‌تیک برای سازگاری SQLite/MySQL |
| `app/Support/Crypto.php` | AES-256-GCM با کلید فایل `storage/keys/app.key` |
| `app/Support/Settings.php` | کش تنظیمات + مقادیر پیش‌فرض از `config/settings.php` |
| `app/Repositories/*` | دسترسی داده؛ بدون SQL در کنترلرها |
| `app/Services/Gateway/*` | موتور اصلی: مسیریابی، آداپتور، سلامت، خطا، استریم |
| `app/Services/QuotaService.php` | بررسی/کسر سهمیه روزانه (چت و API جدا) |
| `app/Services/ProviderTester.php` | تست اتصال سرویس‌دهنده/مدل برای پنل مدیریت |

---

## چرخه یک درخواست `POST /v1/chat/completions`

1. **مسیر و میان‌افزار:** مسیر stateless است؛ نشست شروع نمی‌شود. CORS و `OPTIONS` پشتیبانی می‌شوند.
2. **احراز هویت:** هدر `Authorization: Bearer pb-...` خوانده می‌شود. کلید با SHA-256 تطبیق داده می‌شود، کاربر فعال بررسی و `last_used_at` به‌روز می‌شود.
3. **اعتبارسنجی بدنه:** JSON معتبر، وجود `messages` غیرخالی، طول کل ورودی ≤ ۸۰۰۰ کاراکتر، `model` غیرخالی.
4. **سهمیه (پیش از اجرا):** `QuotaService::ensure(user, 'api')`. مدیر سهمیه نامحدود دارد. در صورت اتمام، خطای `429 insufficient_quota`.
5. **مسیریابی:** `RoutingEngine::resolveTarget(model, allowDirect)`:
   - اگر نام برابر `slug` یک دسته فعال باشد → نوع `category`
   - اگر دسترسی مستقیم مجاز و نام برابر `model_code` باشد → نوع `model`
   - وگرنه `404 model_not_found`
6. **ساخت کاندیداها:** `candidatesFor()` با فیلترهای فعال بودن مدل/سرویس‌دهنده/کلید، سلامت یا پایان Cooldown، و در صورت نیاز `supports_json`/`supports_stream`؛ مرتب‌شده بر اساس `cm.priority` سپس `m.id`.
7. **صف تلاش‌ها:** `buildAttempts()` حداکثر ۲ کلید از هر سرویس‌دهنده و در مجموع `max_attempts` (پیش‌فرض ۴) تلاش می‌سازد. کلیدها با LRU انتخاب می‌شوند (`last_used_at` قدیمی‌تر اول؛ کلید بدون استفاده اول).
8. **اجرا:** برای هر تلاش، آداپتور درخواست را می‌سازد، پارامترها پاک‌سازی می‌شوند، `model_code` واقعی جایگزین می‌شود و کلید رمزگشایی‌شده فقط در همان لحظه در حافظه است.
9. **نتیجه موفق:** `HealthManager::success` وضعیت‌ها را سالم می‌کند، سهمیه کسر می‌شود، لاگ با متن کامل و توکن‌ها ثبت می‌شود و پاسخ با افزودن `provider` (نام سرویس‌دهنده، مدل واقعی، تلاش‌ها) برگردانده می‌شود.
10. **نتیجه ناموفق:** `ErrorClassifier` اقدام را تعیین می‌کند (جدول پایین). در صورت `failover` تلاش بعدی؛ در صورت `abort` خطا فوراً به کاربر. پس از پایان تلاش‌ها `503 upstream_unavailable`.

### استریم

در حالت `stream: true` پاسخ با `StreamedResponse` برگردانده می‌شود. تا زمانی که پاسخ بالادستی تأیید نشده (کد ۲۰۰ و `Content-Type` غیر JSON)، هیچ هدر SSE ارسال نمی‌شود؛ بنابراین خطای همه سرویس‌دهنده‌ها به‌صورت JSON خطا دیده می‌شود. پس از تأیید:

1. `openStream()`: `set_time_limit(0)`، پاک‌سازی بافرها، `X-Accel-Buffering: no`، `Cache-Control: no-transform`.
2. ارسال chunk اولیه با نقش `assistant`.
3. تبدیل رویدادهای بالادستی به `chat.completion.chunk` و echo تدریجی.
4. پایان: chunk با `finish_reason`، در صورت درخواست `usage`، سپس `data: [DONE]`.
5. خطای میانه: رویداد `error` با کد `stream_interrupted` و سپس `[DONE]`.
6. ثبت لاگ **یک‌بار** و پس از پایان با کل متن جمع‌آوری‌شده.

اگر سرویس‌دهنده به‌جای SSE پاسخ JSON بدهد، به مسیر غیراستریم برمی‌گردد تا پاسخ کاربر نیمه‌کاره نماند.

---

## اولویت مسیریابی

| رده | سرویس‌دهنده‌ها | نقش |
|---|---|---|
| ۱ (اولویت ۱–۳) | Google AI Studio (Flash)، Groq، Cerebras، SambaNova | سریع، رایگان، پاسخ اصلی |
| ۲ (اولویت ۴–۶) | Mistral، Cohere، Cloudflare | پشتیبان با کیفیت |
| ۳ (اولویت ۷+) | Requesty، Kilo، MegaNova، GonkaBroker | مسیر جایگزین/تجمیعی |

اولویت هر مدل **در هر دسته** جداگانه است (`category_models.priority`)؛ عدد کمتر = زودتر انتخاب می‌شود. این یعنی می‌توان `gemini-3.8-flash` را در `parsibit-auto` اول و در `parsibit-smart` سوم گذاشت.

### مدل‌های مجازی

| مدل | کاربرد | شرط انتخاب |
|---|---|---|
| `parsibit-auto` | پیش‌فرض متعادل | همه مدل‌های دسته |
| `parsibit-fast` | پاسخ کوتاه و سریع | مدل‌های سبک دسته |
| `parsibit-persian` | فارسی روان | مدل‌های با کیفیت فارسی |
| `parsibit-json` | خروجی ساختاریافته | فقط `supports_json = 1` |
| `parsibit-smart` | استدلال و کد | مدل‌های بزرگ‌تر |

پسوند `-json` روی نام مدل (مثل `parsibit-fast-json`) هم `response_format` را اجبار می‌کند و هم فیلتر `supports_json`.

---

## جدول خطاها و اقدام

| وضعیت بالادست | تشخیص | اقدام | نتیجه برای کاربر |
|---|---|---|---|
| 429 با `Retry-After` یا پیام RPM | محدودیت دقیقه | کلید → Cooldown (`Retry-After` یا ۶۰ ثانیه) | Failover |
| 429 با نشانه روزانه یا `Retry-After > 3600` | سهمیه روزانه | کلید → Cooldown ۶ ساعت (قابل تنظیم) | Failover |
| 401 / 402 / 403 | کلید نامعتبر/پرداخت | کلید → `disabled` | Failover |
| 404 | مدل حذف/تغییر نام | مدل → `disabled` | Failover |
| 400/422 با خطای طول کانتکست | پرامپت بزرگ | بدون Cooldown | Failover به مدل بزرگ‌تر |
| 400/422 دیگر | درخواست بد | `abort` | همان ۴۰۰، بدون تلاش مجدد |
| 408 / 5xx / Timeout / خطای شبکه | اختلال موقت | مدل و سرویس‌دهنده → Cooldown تصاعدی ۲/۵/۱۵/۶۰ دقیقه | Failover |
| 200 با بدنه `error` یا خالی | پاسخ بی‌اعتبار | مانند 5xx | Failover |

پس از ۴ تلاش ناموفق: `503` با `type: server_error` و `code: upstream_unavailable` و پیام فارسی قابل فهم.

---

## وضعیت سلامت (بدون Cron)

```
healthy ──(خطا)──▶ cooldown ──(پایان زمان، درخواست بعدی)──▶ half-open
   ▲                                                        │
   └────────────────(موفقیت)────────────────────────────────┘
cooldown ──(خطای مکرر یا 401/404)──▶ disabled (نیازمند اقدام مدیر)
```

- `cooldown_until` به وقت UTC ذخیره می‌شود؛ مقایسه در SQL با `now_utc()`.
- منابع Cooldown‌شده در جست‌وجوی کاندیدا حذف می‌شوند تا زمان پایان؛ سپس خودکار برمی‌گردند.
- `consecutive_failures` پله بعدی را تعیین می‌کند و با موفقیت صفر می‌شود.
- دکمه «تست» در پنل مدیریت، وضعیت را در صورت موفقیت پاک می‌کند.
- هرگز برای بازیابی به اجرای دوره‌ای نیاز نیست؛ این شرط روی هاست اشتراکی حیاتی است.

---

## آداپتورها

| `driver_type` | سرویس‌دهنده‌های نمونه | نکته |
|---|---|---|
| `openai` | Groq، Mistral، SambaNova، Google AI Studio (سازگار)، Requesty، Kilo، MegaNova، GonkaBroker | مسیر `/chat/completions`، پارامترهای استاندارد |
| `cloudflare` | Cloudflare Workers AI | نیازمند `account_id` در `extra_config` |
| `google` | Google Gemini (Native) | تبدیل `messages` و `generateContent` |
| `cohere` | Cohere | تبدیل نقش‌ها و پیام سیستم |
| `demo` | `parsibit-demo` | پاسخ محلی برای آزمایش نصب بدون کلید |

هر آداپتور `AdapterInterface` را پیاده می‌کند: `prepare()`, `parseResponse()`, `prepareModelsList()`, `parseModelsList()`, `isLocal()`, و در صورت نیاز `prepareStream()`. `AdapterFactory` پاک‌سازی پارامترها (حذف فیلدهای ناشناخته، محدودسازی `temperature`، نگاشت `max_tokens`) را انجام می‌دهد.

### افزودن سرویس‌دهنده جدید

1. اگر API آن سازگار با OpenAI است: فقط از پنل، سرویس‌دهنده با درایور `openai` بسازید. کد لازم نیست.
2. در غیر این صورت کلاسی در `app/Services/Gateway/Adapters/` بسازید که `AdapterInterface` را پیاده کند.
3. آن را در `AdapterFactory` ثبت کنید و در صورت نیاز `prepareModelsList` را پیاده کنید.
4. یک تست با `FakeHttpClient` اضافه کنید (نمونه در `tests/run.php`).

---

## داده‌ها

| جدول | نکات کلیدی |
|---|---|
| `providers` | `driver_type`, `base_url`, `extra_config`, سلامت و Cooldown |
| `provider_keys` | `key_enc` (AES-GCM)، `key_hint` برای نمایش، `last_used_at` برای LRU |
| `models` | `model_code` یکتا در هر سرویس‌دهنده، `supports_json/stream`، `is_direct`، سلامت |
| `categories` | مدل‌های مجازی با `slug` |
| `category_models` | many-to-many با `priority` و یکتایی (دسته، مدل) |
| `users` | `role`, `plan`, `font_weight`, `chat_daily_limit`, `api_daily_limit` |
| `api_keys` | `token_prefix` + `token_hash` + `token_enc` (نسخه رمزنگاری‌شده برای نمایش دوباره) |
| `logs` | پرامپت/پاسخ/توکن/تلاش/مدت/IP/خطا؛ ایندکس روی تاریخ و کاربر |
| `usage_daily` | یکتا بر (کاربر، روز ایران، نوع)؛ شمارنده مصرف |
| `settings` | کلید/مقدار متنی با کش |

همه زمان‌ها در دیتابیس **UTC** و از نوع `DATETIME` (در SQLite: `TEXT`) هستند. روز سهمیه با `Asia/Tehran` محاسبه می‌شود.

---

## امنیت

- کلید رمز AES-256-GCM در `storage/keys/app.key` با مجوز 600 ساخته می‌شود؛ اگر حذف شود کلیدهای ذخیره‌شده قابل بازیابی نیستند (باید دوباره وارد شوند).
- توکن API با پیشوند `pb-`؛ برای احراز هویت هش SHA-256 و برای نمایش دوباره نسخه رمزنگاری‌شده AES نگهداری می‌شود.
- نشست: `HttpOnly`, `SameSite=Lax`, چرخش شناسه در ورود؛ remember با selector/validator هش‌شده.
- CSRF اجباری برای همه POSTهای پنل (هدر یا فیلد `_token`).
- محدودیت تلاش ورود بر اساس موبایل و IP.
- پوشه‌های حساس با `.htaccess` و ساختار Document Root محافظت می‌شوند.
- خطاهای داخلی فقط وقتی `APP_DEBUG=1` است پیام واقعی نشان می‌دهند.

---

## اثر تنظیمات

| تنظیم | اثر |
|---|---|
| `max_attempts` | سقف کل تلاش‌ها (پیش‌فرض ۴) |
| `connect_timeout` / `ttfb_timeout` / `stall_timeout` | رفتار cURL در اتصال و استریم |
| `nonstream_timeout` | سقف کل پاسخ غیراستریم |
| `cooldown_seconds_429` / `cooldown_seconds_daily_quota` | مدت Cooldown کلید |
| `cooldown_steps_5xx` | پله‌های تصاعدی دقیقه‌ای |
| `max_input_chars` / `max_output_tokens` | سقف ورودی و خروجی |
| `stream_enabled` | خاموش‌کردن استریم برای همه |
| `allow_direct_model_access` | اجازه استفاده از `model_code` واقعی |
| `history_messages_limit` | تعداد پیام نگه‌داشته‌شده در چت |
| `registration_open` | باز/بسته بودن ثبت‌نام |

---

## محدودیت‌های شناخته‌شده

- شمارش توکن در استریم تقریبی است (تخمین بر اساس طول متن) چون همه سرویس‌دهنده‌ها usage پایانی نمی‌فرستند.
- حذف سرویس‌دهنده، کلیدها و مدل‌های آن را حذف می‌کند؛ لاگ‌های تاریخی با `provider_id` باقی می‌مانند ولی نام سرویس‌دهنده در گزارش ممکن است خالی باشد.
- ویرایش کلید رمزنگاری (`storage/keys/app.key`) همه کلیدهای ذخیره‌شده را از کار می‌اندازد.
- ابزارهای CLI نیازمند دسترسی اجرای PHP هستند؛ روی هاست بدون CLI می‌توان همان SQLهای `database/schema` را دستی اجرا کرد و مدیر را از طریق ثبت‌نام + تغییر نقش ساخت.
