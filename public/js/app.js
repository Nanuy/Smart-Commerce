/* Smart Commerce - small vanilla JS for menus, chat assistant, AJAX add-to-cart and quantity steppers. */
(function () {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const loginUrl = document.body.dataset.loginUrl;

    // ---------- Pop-up messages (toasts) ----------
    const toastStack = document.createElement('div');
    toastStack.className = 'toast-stack';
    toastStack.setAttribute('aria-live', 'polite');
    document.body.appendChild(toastStack);

    function toast(text, type = 'info') {
        if (!text) return;
        const el = document.createElement('div');
        el.className = 'toast toast-' + type;
        el.setAttribute('role', type === 'error' || type === 'warn' ? 'alert' : 'status');
        const msg = document.createElement('span');
        msg.textContent = text;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.setAttribute('aria-label', 'Dismiss');
        close.textContent = '×';
        el.append(msg, close);
        toastStack.appendChild(el);
        requestAnimationFrame(() => el.classList.add('show'));

        const hide = () => {
            el.classList.remove('show');
            setTimeout(() => el.remove(), 250);
        };
        close.addEventListener('click', hide);
        setTimeout(hide, type === 'error' || type === 'warn' ? 6000 : 3500);
    }
    window.toast = toast;

    // Server flash messages (status, errors, validation) become pop-ups.
    document.querySelectorAll('template[data-flash]').forEach((t) => {
        toast(t.content.textContent.trim(), t.dataset.flash);
        t.remove();
    });

    // ---------- Quantity pop-up (add to cart from the assistant) ----------
    const qtyDialog = document.createElement('dialog');
    qtyDialog.className = 'qty-dialog';
    qtyDialog.innerHTML =
        '<form method="dialog">' +
        '<h3 data-qd-name></h3>' +
        '<div class="muted" data-qd-price></div>' +
        '<label class="qd-label" for="qd-input">Quantity</label>' +
        '<div class="row"><div class="qty">' +
        '<button type="button" data-step="-1" aria-label="Fewer">−</button>' +
        '<input id="qd-input" type="number" value="1" min="1" aria-label="Quantity">' +
        '<button type="button" data-step="1" aria-label="More">+</button>' +
        '</div><span class="muted" data-qd-stock></span></div>' +
        '<div class="qd-actions">' +
        '<button class="btn btn-ghost" type="button" data-qd-cancel>Cancel</button>' +
        '<button class="btn" value="ok" type="submit">Add to cart</button>' +
        '</div></form>';
    document.body.appendChild(qtyDialog);
    const qdInput = qtyDialog.querySelector('input');
    qtyDialog.querySelector('[data-qd-cancel]').addEventListener('click', () => qtyDialog.close('cancel'));
    qtyDialog.addEventListener('click', (e) => { if (e.target === qtyDialog) qtyDialog.close('cancel'); }); // click on backdrop

    function askQuantity(form) {
        return new Promise((resolve) => {
            const max = parseInt(form.dataset.max || '99', 10);
            qtyDialog.querySelector('[data-qd-name]').textContent = form.dataset.name || 'Add to cart';
            qtyDialog.querySelector('[data-qd-price]').textContent = form.dataset.price || '';
            qtyDialog.querySelector('[data-qd-stock]').textContent = max + ' available';
            qdInput.max = max;
            qdInput.value = 1;
            qtyDialog.returnValue = '';
            qtyDialog.addEventListener('close', function done() {
                qtyDialog.removeEventListener('close', done);
                if (qtyDialog.returnValue !== 'ok') return resolve(null);
                const n = Math.min(max, Math.max(1, parseInt(qdInput.value, 10) || 1));
                resolve(n);
            });
            qtyDialog.showModal();
            qdInput.select();
        });
    }

    // "No" on the assistant's confirm card
    document.addEventListener('click', (e) => {
        const no = e.target.closest('[data-confirm-no]');
        if (!no) return;
        no.closest('.confirm-card').innerHTML = '<span class="badge">Not added</span>';
        toast('Okay, nothing was added to your cart.');
    });

    // ---------- Dropdown menus ----------
    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-menu-toggle]');
        document.querySelectorAll('.menu.open').forEach((m) => {
            if (!trigger || m !== trigger.closest('.menu')) m.classList.remove('open');
        });
        if (trigger) {
            const menu = trigger.closest('.menu');
            menu.classList.toggle('open');
            trigger.setAttribute('aria-expanded', menu.classList.contains('open'));
        }
    });

    // Seller/admin sidebar on small screens
    document.querySelectorAll('[data-nav-toggle]').forEach((b) =>
        b.addEventListener('click', () => document.querySelector('.panel')?.classList.toggle('nav-open')));

    // ---------- Quantity steppers ----------
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-step]');
        if (!btn) return;
        const input = btn.closest('.qty').querySelector('input');
        const min = parseInt(input.min || '1', 10);
        const max = parseInt(input.max || '99', 10);
        const next = Math.min(max, Math.max(min, (parseInt(input.value, 10) || min) + parseInt(btn.dataset.step, 10)));
        if (next !== parseInt(input.value, 10)) {
            input.value = next;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
    document.addEventListener('change', (e) => {
        if (e.target.matches('[data-autosubmit]')) e.target.form.requestSubmit();
    });

    // ---------- Confirm dialogs ----------
    document.addEventListener('submit', (e) => {
        const msg = e.target.dataset.confirm;
        if (msg && !window.confirm(msg)) e.preventDefault();
    });

    // ---------- AJAX add to cart (product cards and chat) ----------
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('form[data-ajax-cart]');
        if (!form) return;
        e.preventDefault();
        if (!csrf || document.body.dataset.guest === '1') {
            window.location = loginUrl;
            return;
        }
        const body = new FormData(form);
        if (form.hasAttribute('data-qty-prompt')) {
            const qty = await askQuantity(form);
            if (!qty) return;
            body.set('quantity', qty);
        }
        const btn = form.querySelector('button');
        btn.disabled = true;
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body,
            });
            if (res.status === 401) { window.location = loginUrl; return; }
            const data = await res.json();
            toast(data.message || 'Something went wrong.', data.ok ? 'success' : 'error');
            if (data.ok && data.count !== null) {
                document.querySelectorAll('[data-cart-count]').forEach((el) => { el.textContent = data.count; el.hidden = false; });
                const confirm = form.closest('.confirm-card');
                if (confirm) confirm.innerHTML = '<span class="badge badge-good">Added to cart</span>';
            }
        } catch {
            toast('Could not reach the server. Check your connection.', 'error');
        } finally {
            btn.disabled = false;
        }
    });

    // ---------- Product photo preview (seller form) ----------
    document.addEventListener('change', (e) => {
        if (!e.target.matches('[data-image-input]')) return;
        const file = e.target.files[0];
        const preview = e.target.closest('.field')?.querySelector('[data-image-preview]');
        if (!file) return;
        if (file.size > 2 * 1024 * 1024) {
            toast('That photo is larger than 2 MB. Please choose a smaller image.', 'error');
            e.target.value = '';
            return;
        }
        if (preview) {
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
        }
    });

    // ---------- Chat assistant ----------
    const root = document.documentElement;
    const panel = document.getElementById('chat-panel');
    if (!panel) return;

    const log = panel.querySelector('.chat-log');
    const form = panel.querySelector('.chat-form');
    const input = form.querySelector('input[name="message"]');
    const productSlug = panel.dataset.product || '';
    let busy = false;

    function openChat(focus = true) {
        root.classList.add('chat-open');
        log.scrollTop = log.scrollHeight;
        if (focus) input.focus();
        try { sessionStorage.setItem('chat-open', '1'); } catch {}
    }
    function closeChat() {
        root.classList.remove('chat-open');
        try { sessionStorage.removeItem('chat-open'); } catch {}
        document.querySelector('.chat-launcher')?.focus();
    }

    document.querySelectorAll('[data-chat-open]').forEach((b) => b.addEventListener('click', () => openChat()));
    panel.querySelector('[data-chat-close]').addEventListener('click', closeChat);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && root.classList.contains('chat-open')) closeChat(); });
    try { if (sessionStorage.getItem('chat-open') === '1' && window.innerWidth > 640) openChat(false); } catch {}

    function addBuyerBubble(text) {
        const el = document.createElement('div');
        el.className = 'msg msg-buyer';
        el.textContent = text;
        log.appendChild(el);
    }

    async function send(text) {
        text = text.trim();
        if (!text || busy) return;
        busy = true;
        openChat(false);
        addBuyerBubble(text);
        input.value = '';
        const typing = document.createElement('div');
        typing.className = 'typing';
        typing.setAttribute('aria-label', 'Assistant is typing');
        typing.innerHTML = '<span></span><span></span><span></span>';
        log.appendChild(typing);
        log.scrollTop = log.scrollHeight;

        try {
            const res = await fetch(panel.dataset.url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: text, product: productSlug }),
            });
            const data = await res.json().catch(() => ({}));
            typing.remove();
            log.insertAdjacentHTML('beforeend', data.html || errorHtml());
        } catch {
            typing.remove();
            log.insertAdjacentHTML('beforeend', errorHtml());
        } finally {
            busy = false;
            log.scrollTop = log.scrollHeight;
            input.focus();
        }
    }

    function errorHtml() {
        // Graceful fallback when the server or NLP API is unavailable: point to normal search.
        return '<div class="bot-block"><div class="msg msg-bot">Chat is unavailable right now. You can still use the search bar at the top to find products.</div></div>';
    }

    form.addEventListener('submit', (e) => { e.preventDefault(); send(input.value); });

    // Suggestion chips (inside the log and on the home page "ask" box)
    document.addEventListener('click', (e) => {
        const chip = e.target.closest('[data-chat-suggest]');
        if (chip) { e.preventDefault(); send(chip.dataset.chatSuggest || chip.textContent); }
    });
    document.querySelectorAll('[data-chat-ask]').forEach((f) => f.addEventListener('submit', (e) => {
        e.preventDefault();
        const field = f.querySelector('input');
        send(field.value);
        field.value = '';
    }));

    // Helpful / not helpful
    log.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-rate]');
        if (!b) return;
        const box = b.closest('.rate');
        box.classList.add('is-done');
        box.querySelector('[data-rate-thanks]').hidden = false;
        toast('Thanks for the feedback.', 'success');
        await fetch(box.dataset.url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ rating: b.dataset.rate }),
        }).catch(() => {});
    });

    // New conversation
    panel.querySelector('[data-chat-reset]')?.addEventListener('click', async () => {
        await fetch(panel.dataset.resetUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } }).catch(() => {});
        log.querySelectorAll(':scope > :not(.chat-welcome)').forEach((n) => n.remove());
        toast('Started a new conversation.');
        input.focus();
    });

    log.scrollTop = log.scrollHeight;
})();
