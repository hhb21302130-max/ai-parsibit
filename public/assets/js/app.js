/* ------------------------------------------------------------------
   پارسی بیت — اسکریپت سبک رابط کاربری (بدون وابستگی خارجی)
------------------------------------------------------------------ */
(function () {
  'use strict';

  const csrf = () => {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  };

  /* ---------- منوی موبایل سایت ---------- */
  const bindMobileMenu = () => {
    const button = document.getElementById('mobileMenuBtn');
    const menu = document.getElementById('mobileMenu');
    if (!button || !menu) return;
    button.addEventListener('click', () => menu.classList.toggle('hidden'));
    menu.querySelectorAll('[data-menu-link]').forEach((link) => {
      link.addEventListener('click', () => menu.classList.add('hidden'));
    });
  };

  /* ---------- نور تعاملی هیرو ---------- */
  const bindHeroGlow = () => {
    const hero = document.querySelector('[data-hero-glow]');
    const layer = hero ? hero.querySelector('[data-hero-glow-layer]') : null;
    if (!hero || !layer) return;

    let targetX = 50;
    let targetY = 50;
    let currentX = 50;
    let currentY = 50;
    let frame = 0;

    const paint = () => {
      layer.style.setProperty('--hero-x', currentX.toFixed(2) + '%');
      layer.style.setProperty('--hero-y', currentY.toFixed(2) + '%');
    };

    const render = () => {
      frame = 0;
      const dx = targetX - currentX;
      const dy = targetY - currentY;
      currentX += dx * 0.18;
      currentY += dy * 0.18;
      paint();
      if (Math.abs(dx) > 0.08 || Math.abs(dy) > 0.08) {
        frame = window.requestAnimationFrame(render);
      }
    };

    const follow = (event) => {
      const rect = hero.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      targetX = Math.max(0, Math.min(100, ((event.clientX - rect.left) / rect.width) * 100));
      targetY = Math.max(0, Math.min(100, ((event.clientY - rect.top) / rect.height) * 100));

      if (!layer.classList.contains('is-active')) {
        currentX = targetX;
        currentY = targetY;
        paint();
        layer.classList.add('is-active');
      }

      if (!frame) frame = window.requestAnimationFrame(render);
    };

    hero.addEventListener('pointerenter', follow);
    hero.addEventListener('pointermove', follow);
    hero.addEventListener('pointerleave', () => {
      layer.classList.remove('is-active');
    });
  };

  /* ---------- گفتگوی تایپ‌شونده هیرو ---------- */
  const bindHeroChat = () => {
    const root = document.querySelector('[data-hero-chat]');
    const data = document.querySelector('[data-hero-chat-data]');
    if (!root || !data) return;
    const box = root.querySelector('[data-hero-chat-messages]');
    if (!box) return;

    let pairs = [];
    try {
      pairs = JSON.parse(data.textContent || '[]');
    } catch (error) {
      pairs = [];
    }
    if (!Array.isArray(pairs) || pairs.length === 0) return;

    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const wait = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));
    const scroll = () => {
      root.scrollTop = root.scrollHeight;
    };

    const addBubble = (role, text) => {
      const bubble = document.createElement('div');
      bubble.className = 'pb-hero-bubble pb-hero-bubble--' + role;
      bubble.textContent = text || '';
      box.appendChild(bubble);
      scroll();
      return bubble;
    };

    const addTyping = () => {
      const bubble = addBubble('assistant', '');
      bubble.classList.add('pb-hero-typing');
      for (let i = 0; i < 3; i += 1) {
        bubble.appendChild(document.createElement('span'));
      }
      return bubble;
    };

    const typeInto = async (element, text, speed) => {
      for (const char of Array.from(text)) {
        element.textContent += char;
        scroll();
        await wait(speed + (/[،؛.!?؟]/.test(char) ? 35 : 0));
      }
    };

    if (reduceMotion) {
      box.textContent = '';
      pairs.forEach((pair) => {
        addBubble('user', pair.q);
        addBubble('assistant', pair.a);
      });
      scroll();
      return;
    }

    const run = async () => {
      await wait(120);
      while (true) {
        box.textContent = '';
        for (const pair of pairs) {
          const question = addBubble('user', '');
          await typeInto(question, pair.q, 18);
          await wait(220);

          const typing = addTyping();
          await wait(650);
          typing.remove();

          const answer = addBubble('assistant', '');
          await typeInto(answer, pair.a, 9);
          await wait(1100);
        }

        await wait(1600);
        box.style.transition = 'opacity 0.35s ease';
        box.style.opacity = '0';
        await wait(360);
        box.textContent = '';
        box.style.opacity = '1';
      }
    };

    run();
  };

  /* ---------- فرم یکپارچه ورود و ثبت‌نام ---------- */
  const bindAuthForms = () => {
    const mobileForm = document.querySelector('[data-auth-mobile-form]');
    const mobileInput = document.querySelector('[data-auth-mobile-input]');
    const mobileError = document.querySelector('[data-auth-mobile-error]');

    const toLatinDigits = (value) => value.replace(/[۰-۹٠-٩]/g, (char) => {
      const persian = '۰۱۲۳۴۵۶۷۸۹'.indexOf(char);
      if (persian !== -1) return String(persian);
      return String('٠١٢٣٤٥٦٧٨٩'.indexOf(char));
    });

    const sanitizeMobile = (value) => toLatinDigits(String(value)).replace(/\D/g, '').slice(0, 11);

    const setMobileError = (message) => {
      if (!mobileError || !mobileInput) return;
      mobileError.textContent = message;
      mobileError.hidden = message === '';
      mobileInput.classList.toggle('is-invalid', message !== '');
      mobileInput.setAttribute('aria-invalid', message === '' ? 'false' : 'true');
    };

    const validateMobile = (showError = false) => {
      if (!mobileInput) return true;
      const value = mobileInput.value;
      let message = '';
      if (value === '') {
        message = 'شماره موبایل الزامی است.';
      } else if (value.length !== 11) {
        message = 'شماره موبایل اشتباهه؛ باید ۱۱ رقم باشد.';
      } else if (!value.startsWith('09')) {
        message = 'شماره موبایل اشتباهه؛ باید با ۰۹ شروع شود.';
      } else if (/^09(\d)\1{8}$/.test(value)) {
        message = 'شماره موبایل اشتباهه؛ رقم‌های تکراری مجاز نیست.';
      }

      if (showError || message === '' || (mobileError && !mobileError.hidden)) {
        setMobileError(message);
      }
      return message === '';
    };

    if (mobileInput) {
      mobileInput.addEventListener('input', () => {
        const sanitized = sanitizeMobile(mobileInput.value);
        if (mobileInput.value !== sanitized) mobileInput.value = sanitized;
        if (mobileInput.value.length === 11 || (mobileError && !mobileError.hidden)) {
          validateMobile(false);
        }
      });
      mobileInput.addEventListener('blur', () => validateMobile(true));
    }

    if (mobileForm) {
      mobileForm.addEventListener('submit', (event) => {
        if (!validateMobile(true)) {
          event.preventDefault();
          if (mobileInput) mobileInput.focus();
        }
      });
    }

    const passwordInput = document.querySelector('[data-password-input]');
    if (!passwordInput) return;

    const passwordForm = passwordInput.closest('form');
    const bars = Array.from(document.querySelectorAll('[data-password-bar]'));
    const label = document.querySelector('[data-password-label]');
    const ruleNodes = Array.from(document.querySelectorAll('[data-password-rule]'));
    const submitButton = document.querySelector('[data-register-submit]');
    const confirmInput = document.querySelector('[data-password-confirm]');
    const specialPattern = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?`~]/;

    const evaluatePassword = () => {
      const value = passwordInput.value;
      const checks = {
        length: value.length >= 8,
        upper: /[A-Z]/.test(value),
        lower: /[a-z]/.test(value),
        special: specialPattern.test(value),
      };
      const valid = Object.values(checks).every(Boolean);
      const strong = valid && value.length >= 10 && /\d/.test(value);
      const level = !valid ? 'weak' : (strong ? 'strong' : 'medium');

      ruleNodes.forEach((node) => {
        const key = node.getAttribute('data-password-rule') || '';
        node.classList.toggle('is-ok', checks[key] === true);
      });

      const colors = { weak: '#f43f5e', medium: '#f59e0b', strong: '#22c55e' };
      bars.forEach((bar, index) => {
        let color = '#e5e7eb';
        if (value !== '') {
          if (level === 'weak') {
            color = index === 0 ? colors.weak : '#e5e7eb';
          } else if (level === 'medium') {
            color = index < 2 ? colors.medium : '#e5e7eb';
          } else {
            color = colors.strong;
          }
        }
        bar.style.backgroundColor = color;
      });

      if (label) {
        const labels = { weak: 'ضعیف', medium: 'متوسط', strong: 'قوی' };
        label.textContent = value === '' ? 'قدرت رمز' : labels[level];
        label.style.color = value === '' ? '#6b7280' : colors[level];
      }

      if (submitButton) submitButton.disabled = !valid;
      return { valid };
    };

    passwordInput.addEventListener('input', evaluatePassword);
    evaluatePassword();

    if (passwordForm) {
      passwordForm.addEventListener('submit', (event) => {
        const result = evaluatePassword();
        if (!result.valid) {
          event.preventDefault();
          passwordInput.focus();
          return;
        }
        if (confirmInput && confirmInput.value !== passwordInput.value) {
          event.preventDefault();
          confirmInput.focus();
        }
      });
    }
  };

  /* ---------- سایدبار پنل ---------- */
  const bindSidebar = () => {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (!sidebar) return;

    const open = () => {
      sidebar.classList.remove('hidden');
      if (backdrop) backdrop.classList.remove('hidden');
    };
    const close = () => {
      sidebar.classList.add('hidden');
      if (backdrop) backdrop.classList.add('hidden');
    };

    document.querySelectorAll('[data-sidebar-open]').forEach((el) => el.addEventListener('click', open));
    document.querySelectorAll('[data-sidebar-close]').forEach((el) => el.addEventListener('click', close));
    if (backdrop) backdrop.addEventListener('click', close);
  };

  /* ---------- ساعت تهران ---------- */
  const bindClock = () => {
    const nodes = document.querySelectorAll('[data-clock-time]');
    if (!nodes.length) return;

    const formatter = new Intl.DateTimeFormat('fa-IR', {
      timeZone: 'Asia/Tehran',
      hour: '2-digit',
      minute: '2-digit',
      hour12: false,
    });

    const tick = () => {
      const now = new Date();
      const text = formatter.format(now);
      nodes.forEach((node) => {
        node.textContent = text;
      });
    };
    tick();
    setInterval(tick, 1000);
  };

  /* ---------- دکمه‌های کپی ---------- */
  const bindCopyButtons = () => {
    document.querySelectorAll('[data-copy-target]').forEach((button) => {
      button.addEventListener('click', async () => {
        const id = button.getAttribute('data-copy-target');
        const target = document.getElementById(id);
        if (!target) return;
        const text = target.textContent || '';
        try {
          await navigator.clipboard.writeText(text.trim());
        } catch (error) {
          const area = document.createElement('textarea');
          area.value = text.trim();
          document.body.appendChild(area);
          area.select();
          document.execCommand('copy');
          area.remove();
        }
        const original = button.innerHTML;
        button.textContent = 'کپی شد ✓';
        setTimeout(() => {
          button.innerHTML = original;
        }, 1500);
      });
    });
  };

  /* ---------- تست سرویس‌دهنده و مدل ---------- */
  const postForm = async (url, data) => {
    const body = new URLSearchParams(data);
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'X-CSRF-Token': csrf(),
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
      },
      body,
      credentials: 'same-origin',
    });
    let payload = null;
    try {
      payload = await response.json();
    } catch (error) {
      payload = null;
    }
    if (!response.ok) {
      const message = (payload && payload.error && payload.error.message) || 'خطا در ارتباط با سرور';
      throw new Error(message);
    }
    return payload || {};
  };

  const renderProviderResult = (container, result) => {
    const ok = result.ok === true;
    const details = Array.isArray(result.details) ? result.details : [];
    container.innerHTML = '';

    const box = document.createElement('div');
    box.className =
      'rounded-xl border px-3 py-2 text-xs leading-6 ' +
      (ok ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800');
    box.textContent = (ok ? '✓ ' : '✗ ') + (result.message || '');
    if (result.latency_ms) {
      box.textContent += ' (' + result.latency_ms + ' ms)';
    }
    container.appendChild(box);

    if (details.length) {
      const list = document.createElement('ul');
      list.className = 'mt-2 space-y-1 text-[11px] text-black';
      details.forEach((item) => {
        const li = document.createElement('li');
        li.className = 'flex items-start gap-1.5';
        li.innerHTML =
          '<span class="' + (item.ok ? 'text-emerald-600' : 'text-rose-600') + '">' + (item.ok ? '✓' : '✗') + '</span>' +
          '<span><bdi dir="auto">' + escapeHtml(item.key || '') + '</bdi> — ' + escapeHtml(item.message || '') + '</span>';
        list.appendChild(li);
      });
      container.appendChild(list);
    }
  };

  const escapeHtml = (value) =>
    String(value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));

  const bindTests = () => {
    document.querySelectorAll('[data-test-provider]').forEach((button) => {
      button.addEventListener('click', async () => {
        const id = button.getAttribute('data-test-provider');
        const container = document.querySelector('[data-test-output="' + id + '"]');
        button.disabled = true;
        const label = button.textContent;
        button.textContent = 'در حال تست…';
        try {
          const result = await postForm('/panel/providers/' + id + '/test', { _token: csrf() });
          if (container) renderProviderResult(container, result);
        } catch (error) {
          if (container) {
            container.innerHTML = '<div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">' + escapeHtml(error.message) + '</div>';
          }
        } finally {
          button.disabled = false;
          button.textContent = label;
        }
      });
    });

    document.querySelectorAll('[data-test-model]').forEach((button) => {
      button.addEventListener('click', async () => {
        const id = button.getAttribute('data-test-model');
        const container = document.querySelector('[data-model-result="' + id + '"]');
        button.disabled = true;
        if (container) {
          container.className = 'max-w-64 text-[10px] text-black';
          container.textContent = 'در حال تست…';
        }
        try {
          const result = await postForm('/panel/models/' + id + '/test', { _token: csrf() });
          if (container) {
            container.className = 'max-w-64 text-[10px] ' + (result.ok ? 'text-emerald-700' : 'text-rose-700');
            container.textContent = (result.ok ? '✓ ' : '✗ ') + (result.message || '');
            if (result.content) {
              container.textContent += ' — ' + String(result.content).slice(0, 60);
            }
            if (result.latency_ms) {
              container.textContent += ' (' + result.latency_ms + ' ms)';
            }
          }
        } catch (error) {
          if (container) {
            container.className = 'max-w-64 text-[10px] text-rose-700';
            container.textContent = error.message;
          }
        } finally {
          button.disabled = false;
        }
      });
    });
  };

  /* ---------- درج گروهی کلیدها ---------- */
  const bindKeyImport = () => {
    const form = document.querySelector('[data-key-import]');
    if (!form) return;

    const statusNode = form.querySelector('[data-import-status]');
    const submitButton = form.querySelector('[data-import-submit]');
    const slugCodes = {
      g: 'google-ai-studio',
      q: 'groq',
      cf: 'cloudflare',
      m: 'mistral',
      k: 'kilo',
      r: 'requesty',
      co: 'cohere',
      mn: 'meganova',
      gb: 'gonkabroker',
      sn: 'sambanova',
    };

    const decodePayload = (encoded) => {
      let base64 = encoded.replace(/-/g, '+').replace(/_/g, '/');
      while (base64.length % 4 !== 0) base64 += '=';
      const binary = atob(base64);
      const bytes = new Uint8Array(binary.length);
      for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
      return JSON.parse(new TextDecoder().decode(bytes));
    };

    const hash = window.location.hash.replace(/^#/, '');
    if (hash) {
      const params = new URLSearchParams(hash);
      const encoded = params.get('keys');
      if (encoded) {
        try {
          const payload = decodePayload(encoded);
          let filled = 0;
          Object.keys(payload).forEach((code) => {
            const slug = slugCodes[code] || code;
            const input = form.querySelector('[data-key-input="' + slug + '"]');
            if (!input) return;
            const value = payload[code];
            if (typeof value === 'string') {
              input.value = value;
              filled++;
            } else if (value && typeof value.key === 'string') {
              input.value = value.key;
              filled++;
              const accountInput = form.querySelector('[data-account-input="' + slug + '"]');
              if (accountInput && value.account_id) accountInput.value = value.account_id;
            }
          });
          if (statusNode) {
            statusNode.textContent = filled > 0
              ? filled + ' کلید از لینک پر شد؛ دکمه «درج همه کلیدها» را بزنید.'
              : 'کلیدی برای پر کردن پیدا نشد.';
          }
          if (filled > 0) {
            const first = form.querySelector('[data-key-input]');
            if (first) first.focus({ preventScroll: true });
          }
          if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', window.location.pathname + window.location.search);
          }
        } catch (error) {
          if (statusNode) statusNode.textContent = 'لینک کلیدها معتبر نیست.';
        }
      }
    }

    form.addEventListener('submit', () => {
      if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = 'در حال درج…';
      }
    });
  };

  /* ---------- چت استریم ---------- */
  const bindChat = () => {
    const form = document.getElementById('chat-form');
    const input = document.getElementById('chat-input');
    const messagesBox = document.getElementById('chat-messages');
    const modelSelect = document.getElementById('chat-model');
    const resetButton = document.getElementById('chat-reset');
    const sendButton = document.getElementById('chat-send');
    const statusNode = document.querySelector('[data-chat-status]');
    const quotaNode = document.querySelector('[data-chat-model-quota]');
    if (!form || !input || !messagesBox) return;

    const endpoint = form.getAttribute('data-chat-endpoint');
    const emptyState = messagesBox.querySelector('[data-chat-empty]');
    const storageKey = (window.PB_CHAT && window.PB_CHAT.storageKey) || 'pb_chat_v1';
    const defaultModel = (window.PB_CHAT && window.PB_CHAT.defaultModel) || 'parsibit-auto';
    const modelQuotas = (window.PB_CHAT && window.PB_CHAT.modelQuotas) || {};

    const updateModelQuota = () => {
      if (!quotaNode || !modelSelect) return;
      const quota = modelQuotas[modelSelect.value];
      if (quota) {
        quotaNode.textContent =
          'سهمیه تقریبی: ' + (quota.messages_label || 'نامشخص') +
          (quota.reset_label ? ' · ریست: ' + quota.reset_label : '');
      } else {
        quotaNode.textContent = 'مدل آماده پارسی‌بیت؛ انتخاب خودکار بین چند مدل.';
      }
    };

    /** @type {{role:string, content:string}[]} */
    let history = [];
    let streaming = false;

    try {
      const saved = JSON.parse(localStorage.getItem(storageKey) || '[]');
      if (Array.isArray(saved)) history = saved.filter((m) => m && typeof m.content === 'string');
    } catch (error) {
      history = [];
    }

    if (modelSelect) {
      const savedModel = localStorage.getItem(storageKey + '_model');
      if (savedModel) {
        modelSelect.value = savedModel;
        if (modelSelect.value !== savedModel) modelSelect.value = defaultModel;
      }
      modelSelect.addEventListener('change', () => {
        localStorage.setItem(storageKey + '_model', modelSelect.value);
        updateModelQuota();
      });
      updateModelQuota();
    }

    const persist = () => {
      try {
        localStorage.setItem(storageKey, JSON.stringify(history.slice(-40)));
      } catch (error) {
        /* ظرفیت localStorage پر است */
      }
    };

    const scroll = () => {
      messagesBox.scrollTop = messagesBox.scrollHeight;
    };

    const addBubble = (role, text) => {
      if (emptyState) emptyState.remove();
      const wrap = document.createElement('div');
      wrap.className = 'flex ' + (role === 'user' ? 'justify-start' : 'justify-end');

      const bubble = document.createElement('div');
      bubble.className =
        'max-w-[85%] whitespace-pre-wrap rounded-2xl px-4 py-2.5 text-sm leading-7 ' +
        (role === 'user'
          ? 'bg-brand-500 text-white'
          : 'border border-gray-200 bg-gray-50 text-black');
      bubble.textContent = text;
      wrap.appendChild(bubble);
      messagesBox.appendChild(wrap);
      scroll();
      return bubble;
    };

    const setStatus = (text) => {
      if (statusNode) statusNode.textContent = text || '';
    };

    const renderHistory = () => {
      messagesBox.innerHTML = '';
      if (history.length === 0) {
        if (emptyState) {
          messagesBox.appendChild(emptyState);
        }
        return;
      }
      history.forEach((message) => addBubble(message.role, message.content));
    };

    if (history.length) renderHistory();

    const send = async () => {
      if (streaming) return;
      const text = input.value.trim();
      if (!text) return;

      const model = modelSelect ? modelSelect.value : defaultModel;
      input.value = '';
      input.style.height = 'auto';
      streaming = true;
      if (sendButton) sendButton.disabled = true;
      setStatus('در حال دریافت پاسخ…');

      history.push({ role: 'user', content: text });
      addBubble('user', text);
      const assistantBubble = addBubble('assistant', '');
      assistantBubble.classList.add('pb-caret');

      let answer = '';
      try {
        const response = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrf(),
            Accept: 'text/event-stream',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: JSON.stringify({ model: model, messages: history, stream: true, _token: csrf() }),
          credentials: 'same-origin',
        });

        const contentType = (response.headers.get('content-type') || '').toLowerCase();
        if (!response.ok || !contentType.includes('text/event-stream')) {
          const payload = await response.json().catch(() => null);
          const message =
            (payload && payload.error && payload.error.message) ||
            'خطا در دریافت پاسخ از سرویس. سهمیه یا اتصال را بررسی کنید.';
          throw new Error(message);
        }

        const reader = response.body.getReader();
        const decoder = new TextDecoder('utf-8');
        let buffer = '';

        while (true) {
          const { value, done } = await reader.read();
          if (done) break;
          buffer += decoder.decode(value, { stream: true });
          const events = buffer.split('\n\n');
          buffer = events.pop() || '';

          for (const event of events) {
            for (const line of event.split('\n')) {
              const trimmed = line.trim();
              if (!trimmed.startsWith('data:')) continue;
              const data = trimmed.slice(5).trim();
              if (data === '[DONE]' || data === '') continue;
              let payload;
              try {
                payload = JSON.parse(data);
              } catch (error) {
                continue;
              }
              if (payload.error) {
                throw new Error(payload.error.message || 'خطای سرویس‌دهنده');
              }
              const delta = payload.choices && payload.choices[0] && payload.choices[0].delta;
              if (delta && typeof delta.content === 'string') {
                answer += delta.content;
                assistantBubble.textContent = answer;
                scroll();
              }
            }
          }
        }

        assistantBubble.classList.remove('pb-caret');
        if (answer.trim() === '') {
          assistantBubble.textContent = 'پاسخی دریافت نشد. دوباره تلاش کنید.';
          history.pop();
        } else {
          history.push({ role: 'assistant', content: answer });
        }
        persist();
        setStatus('');
      } catch (error) {
        assistantBubble.classList.remove('pb-caret');
        assistantBubble.classList.add('!border-rose-200', '!bg-rose-50', '!text-rose-700');
        assistantBubble.textContent = error.message || 'خطا در دریافت پاسخ';
        history.pop();
        persist();
        setStatus('خطا');
      } finally {
        streaming = false;
        if (sendButton) sendButton.disabled = false;
        input.focus();
      }
    };

    form.addEventListener('submit', (event) => {
      event.preventDefault();
      send();
    });

    input.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        send();
      }
    });

    input.addEventListener('input', () => {
      input.style.height = 'auto';
      input.style.height = Math.min(input.scrollHeight, 160) + 'px';
    });

    if (resetButton) {
      resetButton.addEventListener('click', () => {
        if (streaming) return;
        history = [];
        persist();
        messagesBox.innerHTML = '';
        if (emptyState) messagesBox.appendChild(emptyState);
        setStatus('');
      });
    }
  };


  /* ---------- کپی مقدار از data-copy-value ---------- */
  const copyText = async (text) => {
    try {
      await navigator.clipboard.writeText(text);
    } catch (error) {
      const area = document.createElement('textarea');
      area.value = text;
      document.body.appendChild(area);
      area.select();
      document.execCommand('copy');
      area.remove();
    }
  };

  const bindCopyValues = () => {
    document.querySelectorAll('[data-copy-value]').forEach((button) => {
      button.addEventListener('click', async () => {
        await copyText(button.getAttribute('data-copy-value') || '');
        button.classList.add('!border-emerald-300', '!text-emerald-600');
        setTimeout(() => button.classList.remove('!border-emerald-300', '!text-emerald-600'), 1400);
      });
    });
  };

  /* ---------- مودال‌های سبک ---------- */
  const openDialog = (dialog) => {
    if (!dialog) return;
    if (typeof dialog.showModal === 'function') {
      if (!dialog.open) dialog.showModal();
    } else {
      dialog.setAttribute('open', 'open');
    }
  };

  const closeDialog = (dialog) => {
    if (!dialog) return;
    if (typeof dialog.close === 'function') dialog.close();
    else dialog.removeAttribute('open');
  };

  const bindModals = () => {
    const dialogs = document.querySelectorAll('dialog[data-modal]');
    dialogs.forEach((dialog) => {
      dialog.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => closeDialog(dialog));
      });
      dialog.addEventListener('click', (event) => {
        if (event.target === dialog) closeDialog(dialog);
      });
    });

    document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
      trigger.addEventListener('click', (event) => {
        event.preventDefault();
        const dialog = document.getElementById(trigger.getAttribute('data-modal-open') || '');
        if (!dialog) return;

        const title = trigger.getAttribute('data-modal-title');
        const body = trigger.getAttribute('data-modal-body');
        const titleNode = dialog.querySelector('[data-modal-title]');
        const bodyNode = dialog.querySelector('[data-modal-body]');
        if (title !== null && titleNode) titleNode.textContent = title;
        if (body !== null && bodyNode) bodyNode.textContent = body;
        openDialog(dialog);
      });
    });
  };

  /* ---------- نمایش و کپی دوباره توکن API ---------- */
  const bindTokenReveal = () => {
    document.querySelectorAll('[data-token-toggle]').forEach((button) => {
      button.addEventListener('click', () => {
        const row = button.closest('[data-token-row]');
        const code = row ? row.querySelector('[data-token-value]') : null;
        if (!code) return;
        const full = code.getAttribute('data-token-full') || '';
        const masked = code.getAttribute('data-token-masked') || '';
        const isOpen = code.getAttribute('data-revealed') === '1';
        code.textContent = isOpen ? masked : full;
        code.setAttribute('data-revealed', isOpen ? '0' : '1');
        button.setAttribute('aria-pressed', isOpen ? 'false' : 'true');
        button.setAttribute('aria-label', isOpen ? 'نمایش توکن' : 'پنهان کردن توکن');
      });
    });
  };

  /* ---------- پیش‌نمایش زنده ترتیب اولویت مدل‌های دسته ---------- */
  const bindPriorityPreview = () => {
    const preview = document.querySelector('[data-priority-preview]');
    if (!preview) return;
    const inputs = Array.from(document.querySelectorAll('[data-priority-model]'));
    if (inputs.length === 0) return;

    const render = () => {
      const rows = inputs
        .map((input) => ({
          priority: Number(input.value),
          id: Number(input.getAttribute('data-priority-id') || 0),
          name: input.getAttribute('data-priority-name') || 'مدل',
        }))
        .filter((row) => Number.isFinite(row.priority) && row.priority > 0)
        .sort((a, b) => a.priority - b.priority || a.id - b.id);

      preview.replaceChildren();

      if (rows.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'text-[11px] leading-6 text-black';
        empty.textContent = 'هنوز هیچ اولویتی وارد نشده است. به مدل‌هایی که می‌خواهی در این دسته باشند عدد بده.';
        preview.appendChild(empty);
        return;
      }

      const caption = document.createElement('p');
      caption.className = 'text-[11px] font-medium text-black';
      caption.textContent = 'ترتیب واقعی پرسش از مدل‌ها:';
      preview.appendChild(caption);

      const list = document.createElement('div');
      list.className = 'mt-2 flex flex-wrap items-center gap-1.5';
      rows.forEach((row, index) => {
        const chip = document.createElement('span');
        chip.className = 'inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2 py-1 text-[10px] text-black';

        const order = document.createElement('span');
        order.className = 'grid size-4 place-items-center rounded-full bg-brand-500 text-[9px] text-white';
        order.textContent = new Intl.NumberFormat('fa-IR').format(index + 1);

        const name = document.createElement('span');
        name.textContent = row.name;

        const priority = document.createElement('span');
        priority.className = 'text-black/60';
        priority.textContent = '· اولویت ' + new Intl.NumberFormat('fa-IR').format(row.priority);

        chip.append(order, name, priority);
        list.appendChild(chip);

        if (index < rows.length - 1) {
          const arrow = document.createElement('span');
          arrow.className = 'text-[10px] text-black/40';
          arrow.textContent = '←';
          list.appendChild(arrow);
        }
      });
      preview.appendChild(list);

      const assist = document.createElement('p');
      assist.className = 'mt-2 text-[10px] leading-5 text-black';
      assist.textContent = indexFirstNote(rows);
      preview.appendChild(assist);
    };

    const indexFirstNote = (rows) => {
      const first = rows[0];
      const duplicate = rows.some((row, index) => index > 0 && row.priority === rows[index - 1].priority);
      const base = 'اول سؤال به «' + first.name + '» می‌رود. اگر این مدل خطا بدهد، در Cooldown باشد یا تایم‌اوت شود، بعدی امتحان می‌شود.';
      return duplicate ? base + ' چند مدل اولویت یکسان دارند؛ در این حالت ترتیب نهایی بر اساس شناسه مدل است.' : base;
    };

    inputs.forEach((input) => {
      input.addEventListener('input', render);
      input.addEventListener('change', render);
    });
    render();
  };

  /* ---------- رفتار اطلاعات مدل ---------- */
  const bindModelInfo = () => {
    const dataNode = document.getElementById('model-info-data');
    const dialog = document.getElementById('model-info-modal');
    if (!dataNode || !dialog) return;

    let infoMap = {};
    try {
      infoMap = JSON.parse(dataNode.textContent || '{}');
    } catch (error) {
      infoMap = {};
    }

    const number = (value) => new Intl.NumberFormat('fa-IR').format(value);
    const make = (tag, className, text) => {
      const node = document.createElement(tag);
      if (className) node.className = className;
      if (text !== undefined && text !== null) node.textContent = String(text);
      return node;
    };
    const card = (label, value, note, valueClass) => {
      const box = make('div', 'rounded-xl border border-gray-200 bg-gray-50/60 p-3');
      box.appendChild(make('p', 'text-[10px] text-black', label));
      box.appendChild(make('p', valueClass || 'mt-1 text-sm font-semibold text-black', value));
      if (note) box.appendChild(make('p', 'mt-1 text-[10px] leading-5 text-black', note));
      return box;
    };

    const render = (info) => {
      const titleNode = dialog.querySelector('[data-modal-title]');
      const bodyNode = dialog.querySelector('[data-modal-body]');
      if (!titleNode || !bodyNode) return;

      titleNode.textContent = info.title;
      bodyNode.replaceChildren();

      bodyNode.appendChild(make('p', 'text-[11px] text-black', info.provider + ' · ' + info.code));
      bodyNode.appendChild(make('p', 'mt-3 text-sm leading-7 text-black', info.summary));

      const grid = make('div', 'mt-4 grid gap-3 sm:grid-cols-2');
      grid.appendChild(card('سهمیه استفاده', info.free_plan, info.free_note));
      let tokenNote = 'کانتکست یعنی مجموع توکن ورودی و خروجی که مدل می‌تواند ببیند.';
      if (info.output_is_platform) {
        tokenNote = 'سقف خروجی اختصاصی مدل ثبت نشده؛ سقف پارسیبیت اعمال می‌شود.';
      } else if (Number(info.platform_output) > 0 && Number(info.output) > Number(info.platform_output)) {
        tokenNote = 'عدد خروجی ظرفیت خود مدل است؛ سقف فعلی پارسیبیت ' + number(info.platform_output) + ' توکن است.';
      }
      grid.appendChild(card(
        'توکن‌ها',
        'کانتکست: ' + (info.context > 0 ? number(info.context) : 'نامشخص') + ' / خروجی: ' + number(info.output),
        tokenNote
      ));
      bodyNode.appendChild(grid);

      bodyNode.appendChild(make('p', 'mt-4 text-[11px] font-medium text-black', 'برای چه کارهایی بهتر است؟'));
      const chips = make('div', 'mt-1.5 flex flex-wrap gap-1.5');
      (info.best_for || []).forEach((item) => {
        chips.appendChild(make('span', 'rounded-full bg-brand-50 px-2 py-1 text-[10px] text-brand-700', item));
      });
      bodyNode.appendChild(chips);

      const caps = make('div', 'mt-3 flex flex-wrap gap-1.5');
      if (info.json) caps.appendChild(make('span', 'pb-chip text-[10px]', 'JSON ساختاریافته'));
      if (info.stream) caps.appendChild(make('span', 'pb-chip text-[10px]', 'استریم (SSE)'));
      if (info.direct) caps.appendChild(make('span', 'pb-chip text-[10px]', 'فراخوانی مستقیم'));
      if (caps.children.length) bodyNode.appendChild(caps);

      if (info.notes) {
        bodyNode.appendChild(make('p', 'mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-[11px] leading-6 text-amber-800', 'یادداشت مدیر: ' + info.notes));
      }
    };

    document.querySelectorAll('[data-model-info]').forEach((button) => {
      button.addEventListener('click', () => {
        const id = button.getAttribute('data-model-info');
        const info = infoMap[id];
        if (!info) return;
        render(info);
        openDialog(dialog);
      });
    });
  };

  /* ---------- سهمیه و مصرف مدل ---------- */
  const bindModelQuota = () => {
    const dataNode = document.getElementById('quota-info-data');
    const dialog = document.getElementById('quota-info-modal');
    if (!dataNode || !dialog) return;

    let quotaMap = {};
    try {
      quotaMap = JSON.parse(dataNode.textContent || '{}');
    } catch (error) {
      quotaMap = {};
    }

    const make = (tag, className, text) => {
      const node = document.createElement(tag);
      if (className) node.className = className;
      if (text !== undefined && text !== null) node.textContent = String(text);
      return node;
    };
    const card = (label, value, note) => {
      const box = make('div', 'rounded-xl border border-gray-200 bg-gray-50/60 p-3');
      box.appendChild(make('p', 'text-[10px] text-black', label));
      box.appendChild(make('p', 'mt-1 text-sm font-semibold leading-6 text-black', value));
      if (note) box.appendChild(make('p', 'mt-1 text-[10px] leading-5 text-black', note));
      return box;
    };
    const readClass = (tone) => {
      if (tone === 'good') return 'border-emerald-200 bg-emerald-50 text-emerald-700';
      if (tone === 'warn') return 'border-amber-200 bg-amber-50 text-amber-700';
      return 'border-gray-200 bg-gray-50 text-black';
    };

    const render = (info) => {
      const titleNode = dialog.querySelector('[data-modal-title]');
      const bodyNode = dialog.querySelector('[data-modal-body]');
      if (!titleNode || !bodyNode) return;

      titleNode.textContent = 'سهمیه ' + (info.title || 'مدل');
      bodyNode.replaceChildren();
      bodyNode.appendChild(make('p', 'text-[11px] text-black', (info.provider || '') + ' · ' + (info.code || '')));

      const grid = make('div', 'mt-3 grid gap-2 sm:grid-cols-2');
      grid.appendChild(card('سهمیه رایگان', info.plan_label || 'نامشخص', info.plan_note || ''));
      grid.appendChild(card('تقریباً چند پیام', info.messages_label || 'نامشخص', info.messages_note || ''));
      grid.appendChild(card('کِی ریست می‌شود؟', info.reset_label || 'نامشخص', info.reset_note || ''));
      const usageBox = make('div', 'rounded-xl border border-gray-200 bg-gray-50/60 p-3');
      usageBox.appendChild(make('p', 'text-[10px] text-black', 'مصرف تو از پارسی‌بیت'));
      (info.usage_lines || []).forEach((line) => {
        const row = make('div', 'mt-2 flex items-center justify-between gap-3 border-t border-gray-200 pt-2');
        row.appendChild(make('span', 'text-[10px] text-black', line.label || ''));
        row.appendChild(make('span', 'text-[11px] text-black', line.value || '—'));
        usageBox.appendChild(row);
      });
      if (info.remaining_label && info.remaining_label !== '—') {
        usageBox.appendChild(make('p', 'mt-2 text-[11px] font-medium text-black', 'باقی‌مانده تقریبی: ' + info.remaining_label));
      }
      grid.appendChild(usageBox);
      bodyNode.appendChild(grid);

      const read = make('div', 'mt-3 rounded-xl border px-3 py-2 text-[11px] leading-6 ' + readClass(info.read_tone));
      read.appendChild(make('p', 'font-medium', info.read_label || 'وضعیت خواندن مصرف نامشخص است'));
      if (info.read_note) read.appendChild(make('p', 'mt-0.5 text-[10px] leading-5', info.read_note));
      bodyNode.appendChild(read);

      if ((info.notes || []).length) {
        bodyNode.appendChild(make('p', 'mt-3 text-[11px] font-medium text-black', 'یادداشت'));
        const list = make('ul', 'mt-1 list-inside list-disc space-y-1 text-[10px] leading-5 text-black');
        info.notes.forEach((note) => list.appendChild(make('li', '', note)));
        bodyNode.appendChild(list);
      }

      const links = make('div', 'mt-3 flex flex-wrap items-center gap-3 text-[10px]');
      if (info.dashboard_url) {
        const dashboard = make('a', 'text-brand-700 hover:underline', 'داشبورد سرویس');
        dashboard.href = info.dashboard_url;
        dashboard.target = '_blank';
        dashboard.rel = 'noopener noreferrer';
        links.appendChild(dashboard);
      }
      if (info.source_url) {
        const source = make('a', 'text-brand-700 hover:underline', info.source_label || 'منبع');
        source.href = info.source_url;
        source.target = '_blank';
        source.rel = 'noopener noreferrer';
        links.appendChild(source);
      }
      if (links.children.length) bodyNode.appendChild(links);
      bodyNode.appendChild(make('p', 'mt-2 text-[10px] text-black', 'بررسی منابع: ' + (info.checked || '—')));
    };

    document.querySelectorAll('[data-model-quota]').forEach((button) => {
      button.addEventListener('click', () => {
        const id = button.getAttribute('data-model-quota');
        const info = quotaMap[id];
        if (!info) return;
        render(info);
        openDialog(dialog);
      });
    });
  };

  const init = () => {
    bindMobileMenu();
    bindHeroGlow();
    bindHeroChat();
    bindAuthForms();
    bindSidebar();
    bindClock();
    bindCopyButtons();
    bindCopyValues();
    bindModals();
    bindTokenReveal();
    bindPriorityPreview();
    bindModelInfo();
    bindModelQuota();
    bindTests();
    bindKeyImport();
    bindChat();

    document.querySelectorAll('[data-flash]').forEach((flash) => {
      setTimeout(() => flash.remove(), 7000);
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
