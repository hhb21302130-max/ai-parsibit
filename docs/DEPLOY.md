# راهنمای استقرار پارسی بیت

**نسخه:** ۱.۰ · **تاریخ:** ۱۷ آذر ۱۴۰۵ · **هدف:** `https://ai.parsibit.ir/`

این سند فرض می‌کند کد در یک هاست اشتراکی با Apache یا یک سرور Nginx قرار می‌گیرد. مسیر نمونه: `/home/parsibit/ai.parsibit.ir`.

---

## ۱. پیش‌نیازها

| مورد | حداقل |
|---|---|
| PHP | ۸.۱ (پیشنهاد ۸.۳) |
| افزونه‌های PHP | `pdo_mysql` یا `pdo_sqlite`، `curl`، `mbstring`، `openssl`، `json`، `session` |
| دیتابیس | MySQL 5.7+ / MariaDB 10.3+ (یا SQLite برای شروع) |
| وب‌سرور | Apache با `mod_rewrite` یا Nginx |
| SSL | گواهی معتبر (Let's Encrypt کافی است) |
| دسترسی اختیاری | اجرای CLI برای `bin/*.php` و `tests/run.php` |

بررسی سریع روی سرور:

```bash
php -v
php -m | grep -E 'pdo_mysql|curl|mbstring|openssl|json'
```

---

## ۲. آپلود و چیدمان

```
/home/parsibit/ai.parsibit.ir/
├── app/ config/ database/ docs/ resources/ routes/ storage/ tests/ bin/
└── public/            ← Document Root باید اینجا باشد
    ├── index.php
    ├── .htaccess
    └── assets/        (css، js، fonts، img)
```

**مهم:** فقط `public/` باید از وب قابل دسترس باشد. اگر کنترل پنل هاست اجازه تغییر Document Root را نمی‌دهد، ریشه دامنه را روی پوشه پروژه بگذارید؛ فایل `.htaccess` ریشه، درخواست‌ها را به `public/` هدایت و پوشه‌های حساس را مسدود می‌کند.

```bash
# مجوزها (نمونه)
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 storage
chmod 600 config/provider-keys.local.php 2>/dev/null || true
```

`storage/` باید توسط کاربر وب‌سرور قابل نوشتن باشد (کلید رمزنگاری، لاگ‌ها، کش، دیتابیس SQLite).

---

## ۳. پیکربندی محیط

```bash
cp .env.example .env
```

نمونه تولید:

```ini
APP_ENV=production
APP_DEBUG=0
APP_URL=https://ai.parsibit.ir
APP_BASE_PATH=

DB_DRIVER=mysql
DB_HOST=localhost
DB_PORT=3306
DB_NAME=parsibit_ai
DB_USER=parsibit_ai
DB_PASS=رمز-قوی-دیتابیس

SESSION_NAME=pbsid
FORCE_HTTPS=1
```

> `APP_DEBUG=0` در تولید الزامی است؛ در غیر این صورت پیام خطاهای داخلی به کاربر نشان داده می‌شود.
> اگر پروژه در زیرمسیر نصب می‌شود (مثلاً `example.com/ai`)، `APP_BASE_PATH=/ai` را تنظیم کنید.

---

## ۴. ساخت دیتابیس (MySQL)

```sql
CREATE DATABASE parsibit_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'parsibit_ai'@'localhost' IDENTIFIED BY 'رمز-قوی-دیتابیس';
GRANT ALL PRIVILEGES ON parsibit_ai.* TO 'parsibit_ai'@'localhost';
FLUSH PRIVILEGES;
```

سپس:

```bash
php bin/install.php --admin=09121234567 --password='رمز-قوی-مدیر'
```

این دستور:
1. جداول را از `database/schema/mysql.sql` می‌سازد (یا `sqlite.sql` اگر `DB_DRIVER=sqlite` باشد).
2. تنظیمات پیش‌فرض را درج می‌کند.
3. ۱۱ سرویس‌دهنده، ۲۹ مدل و ۵ مدل مجازی را می‌سازد.
4. حساب مدیر را ایجاد می‌کند.

اگر رمز عبور را حذف کنید، یک رمز موقت چاپ می‌شود؛ آن را ذخیره و بعد از اولین ورود تغییر دهید.

---

## ۵. کلیدهای سرویس‌دهنده‌ها

کلیدها را **هرگز** داخل کد یا گیت نگذارید:

```bash
cp config/provider-keys.example.php config/provider-keys.local.php
# فایل را باز کنید و کلیدهای واقعی را وارد کنید
php bin/seed.php --keys
```

ساختار فایل محلی (در `.gitignore` است):

```php
return [
    'google-ai-studio' => [
        ['label' => 'کلید اصلی', 'key' => 'AIza...'],
    ],
    'groq' => [
        ['label' => 'کلید اصلی', 'key' => 'gsk_...'],
        ['label' => 'کلید دوم',   'key' => 'gsk_...'],
    ],
    'cloudflare' => [
        ['label' => 'کلید اصلی', 'key' => '...', 'extra' => ['account_id' => '...']],
    ],
];
```

- کلیدها AES-256-GCM رمزنگاری می‌شوند؛ کلید رمز در `storage/keys/app.key` است.
- **از `storage/keys/app.key` و دیتابیس با هم بکاپ بگیرید**؛ یکی بدون دیگری کلیدها را قابل بازیابی نمی‌کند.
- پس از ورود، در پنل مدیریت → «لیست سایت‌ها» دکمه «تست اتصال» هر سرویس‌دهنده را بزنید.
- سپس در صفحه «مدل‌ها» دکمه **«به‌روزرسانی کاتالوگ و رفع خطا»** را بزنید تا شناسه‌های جدید اضافه، مدل‌های بازنشسته غیرفعال و کلیدهای غیرفعال‌شده دوباره فعال شوند.
- می‌توانید کلیدها را مستقیم از پنل هم اضافه کنید (رمزنگاری همان‌جا انجام می‌شود).

### درج گروهی از پنل (بدون ترمینال)

روی هاست اشتراکی که اجازه اجرای دستور ندارد، لازم نیست `provider-keys.local.php` بسازید یا `bin/seed.php` اجرا کنید:

1. با حساب مدیر وارد شوید.
2. به **لیست سایت‌ها → درج گروهی کلیدها** بروید (`/panel/providers/import`).
3. کلید هر سرویس‌دهنده را در فیلد مقابلش بگذارید؛ برای Cloudflare فیلد Account ID را هم پر کنید.
   - اگر لینک آماده‌ای با ساختار `#keys=...` دارید، باز کردن آن در همین صفحه فیلدها را خودکار پر می‌کند (اطلاعات بعد از `#` به سرور ارسال نمی‌شود).
4. دکمه **«درج همه کلیدها»** را بزنید.
5. به **لیست سایت‌ها** برگردید و برای هر سرویس‌دهنده **«تست اتصال»** را بزنید.

نکته‌ها:
- کلیدها بلافاصله با AES-256-GCM رمزنگاری و در جدول `provider_keys` ذخیره می‌شوند.
- کلید تکراری (بر اساس اثر انگشت ماسک‌شده) دوباره ثبت نمی‌شود.
- این صفحه برای افزودن کلید دوم و بعدی هم قابل استفاده است؛ فیلد خالی نادیده گرفته می‌شود.
- اگر کلید اشتباه وارد شد، از همان کارت سرویس‌دهنده در لیست سایت‌ها حذفش کنید و دوباره درج کنید.

---

## ۶. پیکربندی وب‌سرور

### Apache (VirtualHost)

```apache
<VirtualHost *:443>
    ServerName ai.parsibit.ir
    DocumentRoot /home/parsibit/ai.parsibit.ir/public

    <Directory /home/parsibit/ai.parsibit.ir/public>
        AllowOverride All
        Require all granted
        Options -Indexes
    </Directory>

    SSLEngine on
    SSLCertificateFile      /etc/letsencrypt/live/ai.parsibit.ir/fullchain.pem
    SSLCertificateKeyFile   /etc/letsencrypt/live/ai.parsibit.ir/privkey.pem

    ErrorLog  ${APACHE_LOG_DIR}/ai.parsibit.ir-error.log
    CustomLog ${APACHE_LOG_DIR}/ai.parsibit.ir-access.log combined
</VirtualHost>
```

در هاست اشتراکی معمولاً فقط ریشه یک پوشه را به وب وصل می‌کنید؛ در آن حالت همان `.htaccess` ریشه کار را انجام می‌دهد. مطمئن شوید `mod_rewrite` و `mod_headers` فعال‌اند.

### Nginx

```nginx
server {
    listen 443 ssl http2;
    server_name ai.parsibit.ir;
    root /home/parsibit/ai.parsibit.ir/public;
    index index.php;

    client_max_body_size 2m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_read_timeout 120s;
        # برای استریم SSE
        fastcgi_buffering off;
        gzip off;
    }

    location ~ /\. { deny all; }

    location ~* \.(css|js|woff2|svg)$ {
        expires 7d;
        add_header Cache-Control "public, immutable";
    }
}
```

> اگر Nginx پیش از Apache یا CDN دارید، بافر پاسخ را برای مسیر `/v1/` خاموش کنید؛ سرور خودمان `X-Accel-Buffering: no` را می‌فرستد، اما پراکسی‌های میانی می‌توانند آن را نادیده بگیرند.

### HTTPS اجباری

با `FORCE_HTTPS=1` هر درخواست HTTP به HTTPS هدایت می‌شود. گواهی را پیش از فعال‌سازی تنظیم کنید تا حلقه ریدایرکت ایجاد نشود.

---

## ۷. تست دود پس از استقرار

```bash
curl -I https://ai.parsibit.ir/                     # 200 و هدرهای امنیتی
curl https://ai.parsibit.ir/health                  # {"status":"ok",...}
curl https://ai.parsibit.ir/assets/css/app.css -I   # 200 و content-type درست
```

سپس در مرورگر:

1. `/` — هدر، قیمت‌ها، فوتر و منوی موبایل
2. `/register` — ثبت‌نام یک حساب آزمایشی
3. `/panel` — پیشخوان، ساعت و تقویم شمسی
4. `/panel/chat` — ارسال پیام و مشاهده استریم
5. `/panel/api` — ساخت کلید و اجرای نمونه cURL
6. `/login` به‌عنوان مدیر → `/panel/providers` → تست اتصال همه سرویس‌دهنده‌ها
7. تست API:

```bash
curl https://ai.parsibit.ir/v1/models -H "Authorization: Bearer pb-..."
curl https://ai.parsibit.ir/v1/chat/completions \
  -H "Authorization: Bearer pb-..." -H "Content-Type: application/json" \
  -d '{"model":"parsibit-auto","messages":[{"role":"user","content":"سلام"}]}'
```

---

## ۸. پشتیبان‌گیری

حداقل روزانه:

```bash
#!/usr/bin/env bash
set -euo pipefail
STAMP=$(date +%Y%m%d-%H%M)
BASE=/home/parsibit/ai.parsibit.ir
BACKUP=/home/parsibit/backups

mkdir -p "$BACKUP"
mysqldump --single-transaction -u parsibit_ai -p"$DB_PASS" parsibit_ai | gzip > "$BACKUP/db-$STAMP.sql.gz"
tar -czf "$BACKUP/storage-$STAMP.tar.gz" -C "$BASE" storage/keys storage/logs .env
find "$BACKUP" -type f -mtime +14 -delete
```

- بکاپ را در سرویس دیگری (S3/فضای ابری) هم کپی کنید.
- **حداقل یک‌بار بازیابی را آزمایش کنید**؛ بکاپ بدون تست بازیابی، بکاپ نیست.
- فایل `.env` شامل رمز دیتابیس است؛ بکاپ آن را رمزنگاری‌شده نگه دارید.

---

## ۹. نگهداری دوره‌ای

| کار | بازه | روش |
|---|---|---|
| تست اتصال سرویس‌دهنده‌ها | روزانه | دکمه تست در پنل مدیریت |
| بررسی لاگ خطای PHP | روزانه | `storage/logs/php-error.log` |
| بازبینی Cooldown و خطاها | هفتگی | فیلتر «خطا» در لاگ‌ها |
| پاک‌سازی لاگ‌های قدیمی | ماهانه | سیاست پیشنهادی ۹۰ روز (فاز ۹) |
| به‌روزرسانی کلیدها | در صورت افشا | ابطال از پنل و ورود کلید جدید |
| بازیابی آزمایشی بکاپ | ماهانه | روی محیط staging |

---

## ۱۰. عیب‌یابی

| نشانه | علت احتمالی | راه‌حل |
|---|---|---|
| صفحه سفید یا ۵۰۰ | خطای PHP | `storage/logs/php-error.log` را ببینید؛ موقتاً `APP_DEBUG=1` و بعد بازگردانید |
| ۴۰۳ روی همه صفحات | Document Root اشتباه | ریشه را روی `public/` بگذارید |
| ۴۱۹ هنگام ارسال فرم | CSRF/کوکی | کوکی‌ها و ساعت سرور را بررسی کنید؛ دامنه/HTTPS را یکسان کنید |
| ۴۰۱ با کلید درست | کلید ابطال شده/کاربر غیرفعال | پنل → API من → کلید جدید |
| `no_candidates` | مدل‌ها یا کلیدها غیرفعال/Cooldown یا دسته خالی | پنل → مدل‌ها → «به‌روزرسانی کاتالوگ و رفع خطا» و تست مجدد |
| `upstream_unavailable` | همه سرویس‌دهنده‌ها خطا | کلید و وضعیت شبکه سرور را بررسی کنید |
| استریم یک‌جا نمایش داده می‌شود | بافر پراکسی/وب‌سرور | `fastcgi_buffering off` و `X-Accel-Buffering: no` |
| ثبت‌نام بسته است | تنظیمات | پنل → تنظیمات → «امکان ثبت‌نام» |
| کلیدها کار نمی‌کنند | تغییر/حذف `storage/keys/app.key` | کلیدها را دوباره وارد کنید |

---

## ۱۱. چک‌لیست امنیتی انتشار

- [ ] `APP_DEBUG=0` و `APP_ENV=production`
- [ ] HTTPS فعال و `FORCE_HTTPS=1`
- [ ] رمز مدیر و دیتابیس قوی و یکتا
- [ ] `config/provider-keys.local.php` با مجوز 600 و خارج از وب‌روت
- [ ] `storage/` فقط برای کاربر وب قابل نوشتن است
- [ ] `.env`, `.git`, `docs`, `tests` از دسترس وب خارج‌اند
- [ ] بکاپ روزانه فعال و یک‌بار بازیابی آزمایش شده
- [ ] `tests/run.php` روی محیط staging سبز است
- [ ] هدرهای امنیتی در پاسخ دیده می‌شوند
