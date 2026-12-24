import AutoNumeric from 'autonumeric';

// Tema terang/gelap mengikuti preferensi tersimpan (sama seperti versi React).
function applyTheme(theme) {
    document.documentElement.dataset.theme = theme;
    localStorage.setItem('duitku.theme', theme);

    const meta = document.getElementById('theme-color-meta');
    if (meta) {
        meta.setAttribute('content', theme === 'dark' ? '#14130f' : '#f6f3ec');
    }
}

const storedTheme = localStorage.getItem('duitku.theme');
applyTheme(storedTheme || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));

window.toggleTheme = () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    applyTheme(next);
};

window.openActionHub = () => {
    const hub = document.getElementById('action-hub');
    if (hub) {
        hub.classList.remove('hidden');
        hub.style.display = 'flex';
    }
};

window.closeActionHub = () => {
    const hub = document.getElementById('action-hub');
    if (hub) {
        hub.classList.add('hidden');
        hub.style.display = 'none';
    }
};

window.closeRecurringModal = () => {
    const modal = document.getElementById('recurring-modal');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
};

let confirmResolver = null;
let confirmTrigger = null;

function finishConfirm(result) {
    const modal = document.getElementById('confirm-modal');
    if (!modal || !confirmResolver) {
        return;
    }

    const resolve = confirmResolver;
    confirmResolver = null;

    modal.classList.add('hidden');
    modal.style.display = 'none';

    if (confirmTrigger && typeof confirmTrigger.focus === 'function') {
        confirmTrigger.focus();
    }
    confirmTrigger = null;

    resolve(result);
}

window.duitkuCloseConfirm = () => {
    finishConfirm(false);
};

window.duitkuConfirm = (options = {}) => {
    const modal = document.getElementById('confirm-modal');
    if (!modal) {
        return Promise.resolve(window.confirm(options.message || options.title || 'Lanjutkan?'));
    }

    if (confirmResolver) {
        finishConfirm(false);
    }

    return new Promise((resolve) => {
        const tone = options.tone === 'danger' ? 'danger' : 'primary';
        const title = document.getElementById('confirm-modal-title');
        const message = document.getElementById('confirm-modal-message');
        const cancel = document.getElementById('confirm-modal-cancel');
        const confirm = document.getElementById('confirm-modal-confirm');
        const primaryIcon = document.getElementById('confirm-modal-icon-primary');
        const dangerIcon = document.getElementById('confirm-modal-icon-danger');

        confirmResolver = resolve;
        confirmTrigger = document.activeElement;

        if (title) {
            title.textContent = options.title || 'Konfirmasi';
        }
        if (message) {
            message.textContent = options.message || '';
        }
        if (cancel) {
            cancel.textContent = options.cancelLabel || 'Batal';
        }
        if (confirm) {
            confirm.textContent = options.confirmLabel || 'Ya, lanjutkan';
            confirm.classList.toggle('btn-primary', tone !== 'danger');
            confirm.classList.toggle('btn-danger', tone === 'danger');
        }
        if (primaryIcon) {
            primaryIcon.style.display = tone === 'danger' ? 'none' : 'flex';
        }
        if (dangerIcon) {
            dangerIcon.style.display = tone === 'danger' ? 'flex' : 'none';
        }

        modal.classList.remove('hidden');
        modal.style.display = 'flex';
        cancel?.focus();
    });
};

function confirmOptionsFromElement(element) {
    return {
        title: element.dataset.confirmTitle || 'Konfirmasi',
        message: element.dataset.confirmMessage || '',
        confirmLabel: element.dataset.confirmLabel || 'Ya, lanjutkan',
        cancelLabel: element.dataset.confirmCancelLabel || 'Batal',
        tone: element.dataset.confirmTone || 'primary',
    };
}

function initConfirmDialog() {
    const modal = document.getElementById('confirm-modal');
    if (!modal) {
        return;
    }

    document.getElementById('confirm-modal-cancel')?.addEventListener('click', () => {
        window.duitkuCloseConfirm();
    });

    document.getElementById('confirm-modal-confirm')?.addEventListener('click', () => {
        finishConfirm(true);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            window.duitkuCloseConfirm();
        }
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) {
            return;
        }

        event.preventDefault();
        if (form.dataset.confirmBusy === 'true') {
            return;
        }

        form.dataset.confirmBusy = 'true';
        const confirmed = await window.duitkuConfirm(confirmOptionsFromElement(form));
        delete form.dataset.confirmBusy;

        if (confirmed) {
            HTMLFormElement.prototype.submit.call(form);
        }
    });

    document.addEventListener('click', async (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const trigger = event.target.closest('[data-confirm-wire]');
        if (!trigger || trigger.dataset.confirmBusy === 'true') {
            return;
        }

        event.preventDefault();
        trigger.dataset.confirmBusy = 'true';

        const confirmed = await window.duitkuConfirm(confirmOptionsFromElement(trigger));
        delete trigger.dataset.confirmBusy;

        if (!confirmed) {
            return;
        }

        const componentElement = trigger.closest('[wire\\:id]');
        const componentId = componentElement?.getAttribute('wire:id');
        const component = componentId && window.Livewire ? window.Livewire.find(componentId) : null;
        if (!component) {
            return;
        }

        const action = trigger.dataset.confirmWire;
        const arg = trigger.dataset.confirmArg;
        if (arg !== undefined && arg !== '') {
            component.call(action, arg);
        } else {
            component.call(action);
        }
    });
}

const toastDuration = 5000;
const toastTransitionMs = 300;
const toastIcons = {
    success: '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>',
    error: '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>',
    close: '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>',
};

function getToastContainer() {
    let container = document.getElementById('duitku-toast-container');

    if (!container) {
        container = document.createElement('div');
        container.id = 'duitku-toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    return container;
}

function dismissToast(toast) {
    if (!toast.isConnected || toast.dataset.toastClosing === 'true') {
        return;
    }

    toast.dataset.toastClosing = 'true';
    toast.classList.add('is-leaving');

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        toast.remove();
        return;
    }

    window.setTimeout(() => toast.remove(), toastTransitionMs);
}

window.duitkuToast = (message, options = {}) => {
    const text = String(message ?? '').trim();
    if (!text) {
        return null;
    }

    options = options || {};

    const type = options.type === 'error' ? 'error' : 'success';
    const hasDuration = options.duration !== undefined && options.duration !== null;
    const requestedDuration = Number(options.duration);
    const duration = hasDuration && Number.isFinite(requestedDuration)
        ? Math.max(0, requestedDuration)
        : toastDuration;

    const toast = document.createElement('div');
    toast.className = 'toast is-entering';
    toast.dataset.toast = '';
    toast.dataset.toastType = type;
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

    const body = document.createElement('div');
    body.className = 'toast-body';

    const icon = document.createElement('span');
    icon.className = 'toast-icon';
    icon.innerHTML = toastIcons[type];

    const messageElement = document.createElement('span');
    messageElement.className = 'toast-message';
    messageElement.textContent = text;
    body.append(icon, messageElement);

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'toast-close';
    close.setAttribute('aria-label', 'Tutup notifikasi');
    close.innerHTML = toastIcons.close;

    toast.append(body, close);
    getToastContainer().appendChild(toast);

    // Paksa browser menerapkan keadaan awal sebelum transisi masuk.
    void toast.offsetWidth;
    toast.classList.remove('is-entering');

    let timeoutId = null;
    if (duration > 0) {
        timeoutId = window.setTimeout(() => dismissToast(toast), duration);
    }

    close.addEventListener('click', () => {
        window.clearTimeout(timeoutId);
        dismissToast(toast);
    });

    return toast;
};

function initToastEvents() {
    const flash = document.querySelector('[data-duitku-flash]');

    if (flash) {
        window.duitkuToast(flash.dataset.toastMessage, {
            type: flash.dataset.toastType,
            duration: toastDuration,
        });
        flash.remove();
    }

    window.addEventListener('duitku-toast', (event) => {
        const detail = event.detail || {};
        window.duitkuToast(detail.message, {
            type: detail.type,
            duration: detail.duration,
        });
    });
}

function escapeHtml(value) {
    return value.replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    }[char]));
}

function renderAiAdvice(element, text) {
    const parts = escapeHtml(text).split('**');

    element.innerHTML = parts
        .map((part, index) => (index % 2 === 1 ? `<strong>${part}</strong>` : part))
        .join('')
        .replace(/\n/g, '<br>');
}

window.loadAiCoach = async () => {
    const card = document.getElementById('ai-coach-card');
    if (!card || card.dataset.aiCoachLoaded === 'true') {
        return;
    }

    const url = card.dataset.aiCoachUrl;
    const adviceElement = document.getElementById('ai-coach-advice');
    const loadingElement = document.getElementById('ai-coach-loading');
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    if (!url || !adviceElement) {
        return;
    }

    try {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
            },
        });

        const data = await response.json();

        if (data.advice) {
            renderAiAdvice(adviceElement, data.advice);
            card.dataset.aiCoachLoaded = 'true';
        }
    } catch (error) {
        console.error('Gagal memuat saran penasihat keuangan:', error);
    } finally {
        loadingElement?.classList.add('hidden');
    }
};

const currencyInputOptions = {
    digitGroupSeparator: '.',
    decimalCharacter: ',',
    decimalPlaces: 0,
    allowDecimalPadding: false,
    emptyInputBehavior: 'null',
    minimumValue: '0',
    modifyValueOnWheel: false,
    modifyValueOnUpDownArrow: false,
    onInvalidPaste: 'ignore',
    watchExternalChanges: true,
};

function initCurrencyInputs(root = document) {
    const inputs = [];

    if (root instanceof Element && root.matches('[data-currency-input]')) {
        inputs.push(root);
    }
    if (root.querySelectorAll) {
        inputs.push(...root.querySelectorAll('[data-currency-input]'));
    }

    inputs.forEach((element) => {
        if (!(element instanceof HTMLInputElement) || AutoNumeric.isManagedByAutoNumeric(element)) {
            return;
        }

        new AutoNumeric(element, currencyInputOptions);
    });
}

function observeCurrencyInputs() {
    initCurrencyInputs();

    if (!document.body) {
        return;
    }

    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node instanceof Element && (node.matches('[data-currency-input]') || node.querySelector('[data-currency-input]'))) {
                    window.requestAnimationFrame(() => initCurrencyInputs(node));
                }
            });
        });
    });

    observer.observe(document.body, { childList: true, subtree: true });
}

window.addEventListener('load', () => {
    if (!('serviceWorker' in navigator) || !window.isSecureContext) {
        return;
    }

    navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initConfirmDialog();
        initToastEvents();
        observeCurrencyInputs();
        window.loadAiCoach();
    });
} else {
    initConfirmDialog();
    initToastEvents();
    observeCurrencyInputs();
    window.loadAiCoach();
}
