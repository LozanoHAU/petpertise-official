/*
 * Site-wide dialogs in the clinic theme, used instead of the browser's own grey pop-ups.
 *
 *  - Confirm: put data-confirm="Question?" on a <form> or on a submit <button>. The form only submits
 *    after the person presses the confirm button. From JavaScript: window.uiConfirm('Question?').then(ok => ...).
 *    Optional data-confirm-ok="Delete" (button text) and data-confirm-tone="danger" | "brand".
 *  - Call: on computers, phone links (href="tel:...") open a box with the number and a Copy button,
 *    instead of the browser asking which app to open. Phones and tablets still dial straight away.
 */

const ICONS = {
    warn: '<path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
    phone: '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/>',
    close: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
};

const icon = (name, cls = 'size-6') =>
    `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name]}</svg>`;

const escapeHtml = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

/** Opens a themed modal. `build(close)` fills it and returns the element to focus first. Resolves with close()'s value. */
function openDialog(label, build) {
    return new Promise((resolve) => {
        const previous = document.activeElement;
        const overlay = document.createElement('div');
        overlay.className = 'fixed inset-0 z-[100] flex items-end justify-center bg-slate-900/50 p-4 backdrop-blur-[2px] sm:items-center';
        overlay.innerHTML = `<div role="dialog" aria-modal="true" aria-label="${escapeHtml(label)}" class="ui-dialog w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl"></div>`;
        const box = overlay.firstElementChild;

        let done = false;
        const close = (value) => {
            if (done) return;
            done = true;
            document.removeEventListener('keydown', onKey, true);
            overlay.remove();
            document.body.classList.remove('overflow-hidden');
            if (previous && previous.focus) previous.focus();
            resolve(value);
        };
        const onKey = (e) => {
            if (e.key === 'Escape') { e.preventDefault(); close(false); }
            if (e.key === 'Tab') { // keep focus inside the dialog
                const items = [...box.querySelectorAll('button, a[href], input')].filter((el) => !el.disabled);
                if (!items.length) return;
                const first = items[0], last = items[items.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        };

        const focusFirst = build(box, close);
        overlay.addEventListener('mousedown', (e) => { if (e.target === overlay) close(false); });
        document.addEventListener('keydown', onKey, true);
        document.body.appendChild(overlay);
        document.body.classList.add('overflow-hidden');
        (focusFirst || box.querySelector('button'))?.focus();
    });
}

/** Themed replacement for window.confirm(). Resolves true when confirmed. */
window.uiConfirm = function (message, { ok = 'Yes, continue', cancel = 'Cancel', tone = 'danger', title = 'Are you sure?' } = {}) {
    const okClass = tone === 'brand' ? 'bg-brand hover:bg-brand-dark' : 'bg-accent hover:bg-accent-dark';
    const badge = tone === 'brand' ? 'bg-brand-light text-brand' : 'bg-accent-light text-accent';

    return openDialog(title, (box, close) => {
        box.innerHTML = `
            <div class="h-1.5 bg-brand-gradient"></div>
            <div class="flex gap-4 p-6">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full ${badge}">${icon('warn')}</span>
                <div class="min-w-0">
                    <h2 class="text-lg font-bold text-slate-900">${escapeHtml(title)}</h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-600">${escapeHtml(message)}</p>
                </div>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">
                <button type="button" data-act="cancel" class="outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded-md border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:border-brand hover:text-brand">${escapeHtml(cancel)}</button>
                <button type="button" data-act="ok" class="outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded-md px-5 py-2.5 text-sm font-bold text-white ${okClass}">${escapeHtml(ok)}</button>
            </div>`;
        box.querySelector('[data-act=cancel]').addEventListener('click', () => close(false));
        box.querySelector('[data-act=ok]').addEventListener('click', () => close(true));
        return box.querySelector('[data-act=cancel]');
    });
};

/** "Call us" box for computers. */
window.uiCall = function (number, href) {
    return openDialog('Call the clinic', (box, close) => {
        box.innerHTML = `
            <div class="relative bg-brand-gradient px-6 pt-6 pb-8 text-white">
                <button type="button" data-act="close" class="absolute top-3 right-3 rounded-full p-1.5 text-white/90 hover:bg-white/15" aria-label="Close">${icon('close', 'size-5')}</button>
                <span class="flex size-12 items-center justify-center rounded-full bg-white text-accent">${icon('phone')}</span>
                <h2 class="mt-4 text-lg font-bold">Call the clinic</h2>
                <p class="mt-1 text-sm text-white/90">Dial this number from your phone.</p>
            </div>
            <div class="p-6">
                <p class="rounded-lg border-2 border-dashed border-brand/40 bg-brand-light/60 px-4 py-4 text-center text-2xl font-bold tracking-wide text-brand select-all">${escapeHtml(number)}</p>
                <p data-copied class="mt-2 h-5 text-center text-xs font-semibold text-emerald-600" aria-live="polite"></p>
                <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                    <button type="button" data-act="copy" class="flex-1 outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded-md bg-accent px-5 py-3 text-sm font-bold text-white hover:bg-accent-dark">Copy number</button>
                    <a href="${escapeHtml(href)}" data-act="app" class="flex-1 outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 rounded-md border-2 border-brand px-5 py-2.5 text-center text-sm font-bold text-brand hover:bg-brand-light">Use a calling app</a>
                </div>
            </div>`;
        box.querySelector('[data-act=close]').addEventListener('click', () => close(false));
        box.querySelector('[data-act=app]').addEventListener('click', () => close(true));
        box.querySelector('[data-act=copy]').addEventListener('click', async () => {
            const note = box.querySelector('[data-copied]');
            try {
                await navigator.clipboard.writeText(number);
                note.textContent = 'Number copied';
            } catch {
                note.textContent = 'Select the number above to copy it';
            }
        });
        return box.querySelector('[data-act=copy]');
    });
};

// ---------------------------------------------------------------- Wiring

// Forms or submit buttons with data-confirm. Runs before the pages' own submit handlers (capture phase).
window.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const source = e.submitter?.dataset.confirm ? e.submitter : form.dataset.confirm ? form : null;
    if (!source) return;

    if (form.dataset.confirmed === '1') { // second pass, after the person said yes
        delete form.dataset.confirmed;
        return;
    }

    e.preventDefault();
    e.stopImmediatePropagation();
    const submitter = e.submitter;
    window.uiConfirm(source.dataset.confirm, {
        ok: source.dataset.confirmOk || 'Yes, continue',
        tone: source.dataset.confirmTone || 'danger',
    }).then((ok) => {
        if (!ok) return;
        form.dataset.confirmed = '1';
        form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
    });
}, true);

// Phone links on computers
const canDial = () =>
    /Android|iPhone|iPad|iPod|Mobile|Windows Phone/i.test(navigator.userAgent)
    || (navigator.maxTouchPoints > 1 && /Macintosh/.test(navigator.userAgent)) // iPadOS
    || !window.matchMedia('(hover: hover) and (pointer: fine)').matches;

document.addEventListener('click', (e) => {
    const link = e.target.closest?.('a[href^="tel:"]');
    if (!link || link.closest('.ui-dialog') || canDial()) return;
    e.preventDefault();
    const href = link.getAttribute('href');
    const clinic = document.querySelector('meta[name="clinic-phone"]');
    const label = clinic && clinic.dataset.link === href ? clinic.content : decodeURIComponent(href.slice(4));
    window.uiCall(label, href);
});
