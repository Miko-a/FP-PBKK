/**
 * PesanYuk: pop-up notifikasi tanpa refresh (FR-23, FR-25) lewat polling 5 detik,
 * plus notifikasi browser saat tab tidak aktif (FR-24, Notification API).
 */
(function () {
    'use strict';

    const POLL_MS = 5000;
    const app = window.App;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function showToast(item) {
        const stack = document.getElementById('toastStack');
        if (!stack || !window.bootstrap) return;
        const el = document.createElement('div');
        el.className = 'toast border-0 shadow';
        el.setAttribute('role', 'alert');
        el.innerHTML = `
            <div class="toast-header">
                <i class="bi bi-${escapeHtml(item.icon)} text-primary me-2" aria-hidden="true"></i>
                <strong class="me-auto">${escapeHtml(item.title)}</strong>
                <small class="text-muted">${escapeHtml(item.time)}</small>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Tutup"></button>
            </div>
            <a class="toast-body d-block text-reset text-decoration-none" href="${escapeHtml(item.url)}">${escapeHtml(item.message)}</a>`;
        stack.appendChild(el);
        const toast = new bootstrap.Toast(el, { delay: 8000 });
        el.addEventListener('hidden.bs.toast', () => el.remove());
        toast.show();
    }

    function showBrowserNotification(item) {
        if (!('Notification' in window) || Notification.permission !== 'granted' || !document.hidden) return;
        const n = new Notification(item.title, { body: item.message, tag: item.id });
        n.onclick = () => { window.focus(); window.location.href = item.url; };
    }

    function renderBell(data) {
        const count = document.getElementById('bellCount');
        const list = document.getElementById('bellList');
        if (count) {
            count.textContent = data.unread_count;
            count.classList.toggle('d-none', data.unread_count === 0);
        }
        if (list) {
            list.innerHTML = data.items.length
                ? data.items.map(i => `
                    <a class="notif-item" href="${escapeHtml(i.url)}">
                        <i class="bi bi-${escapeHtml(i.icon)}"></i>
                        <div class="small"><div class="fw-semibold">${escapeHtml(i.title)}</div>
                        <div class="text-muted">${escapeHtml(i.message)}</div>
                        <div class="text-muted" style="font-size:.72rem">${escapeHtml(i.time)}</div></div>
                    </a>`).join('')
                : '<div class="text-muted small p-3">Belum ada notifikasi baru.</div>';
        }
    }

    // Id notifikasi yang sudah pernah dimunculkan sebagai pop-up, disimpan per pengguna.
    const seenKey = app ? `seen-notifications-${app.userId}` : null;
    const seen = new Set(seenKey ? JSON.parse(localStorage.getItem(seenKey) || '[]') : []);

    async function poll() {
        try {
            const res = await fetch(app.pollUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const data = await res.json();
            renderBell(data);

            const fresh = data.items.filter(i => !seen.has(i.id)).slice(0, 3).reverse();
            fresh.forEach(item => {
                seen.add(item.id);
                showToast(item);
                showBrowserNotification(item);
            });
            if (fresh.length) {
                localStorage.setItem(seenKey, JSON.stringify([...seen].slice(-100)));
                document.dispatchEvent(new CustomEvent('notifications:new', { detail: fresh }));
            }
        } catch (e) {
            // Jaringan putus sementara: coba lagi di putaran berikutnya.
        }
    }

    function setupBrowserPush() {
        const prompt = document.getElementById('pushPrompt');
        const button = document.getElementById('enablePush');
        if (!prompt || !button || !('Notification' in window) || Notification.permission !== 'default') return;
        prompt.classList.remove('d-none');
        button.addEventListener('click', async () => {
            const result = await Notification.requestPermission();
            prompt.classList.add('d-none');
            if (result === 'granted') {
                new Notification(app.appName, { body: 'Notifikasi browser aktif. Anda akan diberi tahu walau tab tidak dibuka.' });
            }
        });
    }

    if (app) {
        setupBrowserPush();
        poll();
        setInterval(poll, POLL_MS);
    }

    // Tombol −/+ pada [data-stepper]: ubah nilai input jumlah; data-autosubmit mengirim form langsung.
    document.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-stepper] [data-step]');
        if (!btn) return;
        const wrap = btn.closest('[data-stepper]');
        const input = wrap.querySelector('input[type=number]');
        const min = Number(input.min || 1), max = Number(input.max || 50);
        const next = Math.min(max, Math.max(min, Number(input.value || min) + Number(btn.dataset.step)));
        if (next === Number(input.value)) return;
        input.value = next;
        if (wrap.hasAttribute('data-autosubmit')) wrap.closest('form').requestSubmit();
    });

    // Klik di mana saja dalam .field-box memfokuskan input-nya
    document.addEventListener('click', (event) => {
        const box = event.target.closest('.field-box');
        if (box && event.target === box) box.querySelector('input')?.focus();
    });

    // Konfirmasi untuk tombol aksi penting: <button data-confirm="Yakin?">
    document.addEventListener('submit', (event) => {
        const submitter = event.submitter;
        const message = submitter?.dataset.confirm || event.target.dataset.confirm;
        if (message && !window.confirm(message)) event.preventDefault();
    });
})();
