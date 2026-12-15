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
        const original = button.textContent;
        button.textContent = 'کپی شد ✓';
        setTimeout(() => {
          button.textContent = original;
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
    if (!form || !input || !messagesBox) return;

    const endpoint = form.getAttribute('data-chat-endpoint');
    const emptyState = messagesBox.querySelector('[data-chat-empty]');
    const storageKey = (window.PB_CHAT && window.PB_CHAT.storageKey) || 'pb_chat_v1';
    const defaultModel = (window.PB_CHAT && window.PB_CHAT.defaultModel) || 'parsibit-auto';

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
      if (savedModel) modelSelect.value = savedModel;
      modelSelect.addEventListener('change', () => localStorage.setItem(storageKey + '_model', modelSelect.value));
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

  const init = () => {
    bindMobileMenu();
    bindSidebar();
    bindClock();
    bindCopyButtons();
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
