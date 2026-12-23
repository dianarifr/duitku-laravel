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

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.loadAiCoach());
} else {
    window.loadAiCoach();
}
