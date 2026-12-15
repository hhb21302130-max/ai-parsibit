# مستندات API پارسی بیت

**نسخه API:** `v1` · **آخرین به‌روزرسانی:** ۱۷ آذر ۱۴۰۵
**آدرس پایه:** `https://ai.parsibit.ir/v1`

API پارسی بیت با **استاندارد OpenAI** سازگار است: اگر کتابخانه یا ابزاری `base_url` را بپذیرد، فقط همین آدرس و کلید پارسی بیت را بدهید. تفاوت اصلی، وجود فیلد اضافی `provider` در پاسخ است که نشان می‌دهد درخواست از کدام سرویس‌دهنده پاسخ گرفته است.

---

## احراز هویت

همه درخواست‌ها به کلید API نیاز دارند:

```http
Authorization: Bearer pb-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

- کلید در پنل کاربری، صفحه «API من» ساخته می‌شود و هر زمان می‌توان دوباره آن را دید یا کپی کرد.
- کلید را در متغیر محیطی نگه دارید؛ هرگز در کد سمت مرورگر یا مخزن گیت قرار ندهید.
- کلید نامعتبر یا غیرفعال → `401`.
- کاربر غیرفعال → `403`.
- در صورت گم شدن، کلید قدیمی را ابطال و کلید جدید بسازید.

---

## مدل‌ها

### `GET /v1/models`

```bash
curl https://ai.parsibit.ir/v1/models \
  -H "Authorization: Bearer $PARSIBIT_API_KEY"
```

```json
{
  "object": "list",
  "data": [
    {"id": "parsibit-auto",    "object": "model", "created": 1766500000, "owned_by": "parsibit", "type": "virtual"},
    {"id": "parsibit-fast",    "object": "model", "created": 1766500000, "owned_by": "parsibit", "type": "virtual"},
    {"id": "parsibit-persian", "object": "model", "created": 1766500000, "owned_by": "parsibit", "type": "virtual"},
    {"id": "parsibit-json",    "object": "model", "created": 1766500000, "owned_by": "parsibit", "type": "virtual"},
    {"id": "parsibit-smart",   "object": "model", "created": 1766500000, "owned_by": "parsibit", "type": "virtual"}
  ]
}
```

| مدل | چه زمانی انتخابش کنید |
|---|---|
| `parsibit-auto` | پیش‌فرض؛ تعادل سرعت، دقت و کیفیت |
| `parsibit-fast` | پاسخ کوتاه، چت لحظه‌ای، سرعت بالا |
| `parsibit-persian` | متن فارسی، نگارش و بازنویسی |
| `parsibit-json` | خروجی JSON معتبر برای برنامه‌نویسی |
| `parsibit-smart` | استدلال، تحلیل، کدنویسی |

> اگر مدیر سیستم «دسترسی مستقیم» را فعال کند، نام مدل واقعی (مثل `gemini-3.8-flash`) هم در لیست و در درخواست‌ها قابل استفاده است. این قابلیت به‌طور پیش‌فرض خاموش است تا مسیریابی خودکار حفظ شود.

---

## چت

### `POST /v1/chat/completions`

#### بدنه درخواست

| فیلد | نوع | الزامی | توضیح |
|---|---|---|---|
| `model` | string | ✔ | یکی از مدل‌های بالا |
| `messages` | array | ✔ | `[{role, content}]` با نقش‌های `system`، `user`، `assistant` |
| `stream` | boolean | ✗ | `true` برای SSE |
| `temperature` | number | ✗ | ۰ تا ۲ (پیش‌فرض سرویس‌دهنده) |
| `top_p` | number | ✗ | ۰ تا ۱ |
| `max_tokens` یا `max_completion_tokens` | integer | ✗ | حداکثر ۲۰۴۸ |
| `response_format` | object | ✗ | `{"type":"json_object"}` یا `json_schema` |
| `stream_options.include_usage` | boolean | ✗ | ارسال usage در پایان استریم |
| `presence_penalty` / `frequency_penalty` | number | ✗ | ‎-۲ تا ۲ |

**محدودیت‌ها:** مجموع طول پیام‌ها حداکثر ۸۰۰۰ کاراکتر؛ خروجی حداکثر ۲۰۴۸ توکن؛ هر درخواست حداکثر ۴ تلاش داخلی (Failover) دارد که به کاربر نشان داده نمی‌شود.

#### نمونه درخواست غیراستریم

```bash
curl https://ai.parsibit.ir/v1/chat/completions \
  -H "Authorization: Bearer $PARSIBIT_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "parsibit-auto",
    "messages": [
      {"role": "system", "content": "پاسخ‌ها را کوتاه و فارسی بده."},
      {"role": "user", "content": "سه مزیت API پارسی بیت را بگو."}
    ],
    "max_tokens": 300,
    "temperature": 0.4
  }'
```

```json
{
  "id": "chatcmpl-3f9a1c7d2b6e",
  "object": "chat.completion",
  "created": 1766500000,
  "model": "parsibit-auto",
  "choices": [
    {
      "index": 0,
      "message": {"role": "assistant", "content": "۱) یک کلید برای چند مدل…"},
      "finish_reason": "stop"
    }
  ],
  "usage": {"prompt_tokens": 42, "completion_tokens": 96, "total_tokens": 138},
  "provider": {
    "name": "گوگل استودیو (Google AI Studio)",
    "slug": "google-ai-studio",
    "model": "gemini-3.8-flash",
    "attempts": 1,
    "latency_ms": 842
  }
}
```

فیلد `provider` برای عیب‌یابی و شفافیت است و در SDKهای استاندارد نادیده گرفته می‌شود.

#### نمونه Python

```python
import os
from openai import OpenAI

client = OpenAI(
    base_url="https://ai.parsibit.ir/v1",
    api_key=os.environ["PARSIBIT_API_KEY"],
)

response = client.chat.completions.create(
    model="parsibit-auto",
    messages=[{"role": "user", "content": "سلام! خودت را معرفی کن."}],
    max_tokens=300,
)

print(response.choices[0].message.content)
```

#### نمونه JavaScript (مرورگر، با CORS)

```js
const response = await fetch('https://ai.parsibit.ir/v1/chat/completions', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${apiKey}`,
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    model: 'parsibit-persian',
    messages: [{ role: 'user', content: 'این متن را روان‌تر بازنویسی کن: …' }],
  }),
});
const data = await response.json();
console.log(data.choices[0].message.content);
```

> در تولید، کلید را از سرور خودتان تزریق کنید؛ قرار دادن کلید در کد سمت مرورگر آن را برای همه افشا می‌کند.

---

## استریم (SSE)

```bash
curl -N https://ai.parsibit.ir/v1/chat/completions \
  -H "Authorization: Bearer $PARSIBIT_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "parsibit-fast",
    "stream": true,
    "messages": [{"role": "user", "content": "یک شعر کوتاه بگو."}]
  }'
```

خروجی:

```
data: {"id":"chatcmpl-…","object":"chat.completion.chunk","created":1766500000,"model":"parsibit-fast","choices":[{"index":0,"delta":{"role":"assistant","content":""},"finish_reason":null}]}

data: {"id":"chatcmpl-…","object":"chat.completion.chunk","created":1766500000,"model":"parsibit-fast","choices":[{"index":0,"delta":{"content":"ای"},"finish_reason":null}]}

…

data: {"id":"chatcmpl-…","object":"chat.completion.chunk","created":1766500000,"model":"parsibit-fast","choices":[{"index":0,"delta":{},"finish_reason":"stop"}]}

data: [DONE]
```

**نکته‌ها**
- همیشه تا رسیدن `data: [DONE]` بخوانید.
- اگر خطایی در میانه استریم رخ دهد، یک رویداد با `error.code = "stream_interrupted"` و سپس `[DONE]` می‌آید.
- اگر هیچ سرویس‌دهنده‌ای پاسخ ندهد، **پیش از ارسال هدرهای استریم** خطای JSON با کد ۵۰۳ برمی‌گردد؛ کلاینت باید هر دو حالت را مدیریت کند.
- برای دریافت usage در پایان، `"stream_options": {"include_usage": true}` بفرستید.

---

## خطاها

همه خطاها یک شکل دارند:

```json
{
  "error": {
    "message": "پیام فارسی قابل نمایش به کاربر",
    "type": "invalid_request_error",
    "code": "context_length_exceeded",
    "param": null
  }
}
```

| HTTP | `type` | `code` نمونه | معنا و راه‌حل |
|---|---|---|---|
| 400 | `invalid_request_error` | `context_length_exceeded` | ورودی بلندتر از ظرفیت مدل‌ها؛ کوتاه کنید |
| 400 | `invalid_request_error` | `null` | بدنه نامعتبر، `messages` خالی یا فیلد نامعتبر |
| 401 | `authentication_error` | `invalid_api_key` | کلید ارسال نشده یا نامعتبر است |
| 403 | `permission_error` | `null` | حساب غیرفعال است |
| 404 | `invalid_request_error` | `model_not_found` | نام مدل اشتباه است یا دسترسی مستقیم بسته است |
| 429 | `insufficient_quota` | `daily_quota_exceeded` | سهمیه روزانه تمام شده؛ فردا (۰۰:۰۰ به وقت ایران) ریست می‌شود |
| 429 | `rate_limit_error` | `rate_limit_exceeded` | محدودیت نرخ؛ کمی بعد دوباره تلاش کنید |
| 503 | `server_error` | `upstream_unavailable` | هیچ سرویس‌دهنده سالمی پاسخ نداد؛ چند دقیقه بعد تلاش کنید |
| 503 | `server_error` | `no_candidates` | برای این دسته/شرط، مدل فعالی وجود ندارد (تنظیمات مدیریت) |

**پاسخ‌های موفق** همیشه `2xx` با JSON هستند، مگر `stream: true` که `text/event-stream` است.

---

## سهمیه و محدودیت نرخ

| طرح | سهمیه روزانه |
|---|---|
| رایگان | ۱۰ درخواست (چت و API جداگانه شمارش می‌شوند) |
| ماهانه (۵۰۰٬۰۰۰ تومان) | ۱۰۰ درخواست |
| مدیر | نامحدود (∞) |

- شمارش در `usage_daily` بر اساس روز تقویم ایران است.
- درخواست ناموفق (خطای سرویس‌دهنده) سهمیه را کم نمی‌کند.
- هر درخواست موفق دقیقاً یک واحد کم می‌کند، حتی اگر چند تلاش داخلی انجام شده باشد.
- محدودیت نرخ سرویس‌دهنده‌های بالادست با Cooldown مدیریت می‌شود و به‌صورت خودکار به سرویس‌دهنده دیگر منتقل می‌شود؛ کاربر معمولاً فقط کندی مختصر را حس می‌کند.

---

## حالت JSON

برای دریافت خروجی ساختاریافته:

```bash
curl https://ai.parsibit.ir/v1/chat/completions \
  -H "Authorization: Bearer $PARSIBIT_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "parsibit-json",
    "response_format": {"type": "json_object"},
    "messages": [
      {"role": "system", "content": "فقط JSON معتبر برگردان. قالب: {\"title\":\"\",\"tags\":[]}"},
      {"role": "user", "content": "یک عنوان و سه برچسب برای مقاله‌ای درباره هوش مصنوعی بساز."}
    ]
  }'
```

توصیه‌ها:
- قالب دقیق را در پیام `system` بنویسید؛ همه مدل‌ها به `json_schema` پایبند نیستند و Gateway در صورت پشتیبانی‌نشدن، `json_object` را نگه می‌دارد.
- همیشه خروجی را با `json.loads`/`JSON.parse` اعتبارسنجی کنید و مسیر جایگزین داشته باشید.
- پسوند `-json` روی هر دسته (مثل `parsibit-fast-json`) هم فیلتر JSON را اعمال می‌کند و هم مدل‌های دارای JSON را اولویت می‌دهد.

---

## رفتار Failover (برای توسعه‌دهنده)

- انتخاب مدل بر اساس دسته و اولویت انجام می‌شود؛ نام سرویس‌دهنده در `provider.slug` قابل مشاهده است.
- اگر سرویس‌دهنده اول خطای موقت بدهد (۴۲۹، ۵xx، تایم‌اوت)، درخواست به‌صورت خودکار به مدل بعدی می‌رود.
- خطای ۴۰۰ مربوط به خود درخواست (مثل بدنه نامعتبر) تکرار نمی‌شود.
- حداکثر ۴ تلاش انجام می‌شود؛ سپس `503` برمی‌گردد.
- استریم فقط بعد از تأیید اولین سرویس‌دهنده شروع می‌شود، بنابراین هرگز نیمه‌کاره رها نمی‌شود.

---

## سازگاری

| مورد | وضعیت |
|---|---|
| `Authorization: Bearer` | ✔ |
| `GET /v1/models` | ✔ |
| `POST /v1/chat/completions` | ✔ |
| `stream: true` (SSE) | ✔ |
| `response_format.json_object` | ✔ (بسته به مدل) |
| `system/user/assistant` | ✔ |
| `function calling` / `tools` | ✗ (برنامه آینده) |
| `embeddings` / تصویر | ✗ (برنامه آینده) |
| CORS برای مرورگر | ✔ (`Access-Control-Allow-Origin: *`) |

برای گزارش خطا یا درخواست قابلیت، از ایمیل پشتیبانی سایت استفاده کنید و شناسه `id` پاسخ یا زمان دقیق درخواست را ذکر کنید.
