export function initMusicNotices(container) {
    const key = `vnv-event-music-notices-${container.dataset.eventKey}`;
    const initial = JSON.parse(container.dataset.initial);
    const status = container.querySelector('[data-notice-status]');
    let seen = {};

    try {
        const saved = JSON.parse(sessionStorage.getItem(key));
        if (saved && typeof saved === 'object' && !Array.isArray(saved)) seen = saved;
    } catch (_) {}
    function remember() {
        try { sessionStorage.setItem(key, JSON.stringify(seen)); } catch (_) {}
    }

    const cards = [...container.querySelectorAll('[data-notice-type]')].map(element => {
        const type = element.dataset.noticeType;
        seen[type] ??= initial[type]?.id ?? 0;
        let timer;
        const hide = () => {
            window.clearTimeout(timer);
            element.hidden = true;
        };
        const allowDismiss = () => {
            window.clearTimeout(timer);
            if (!element.hidden && !element.matches(':hover, :focus-within')) {
                timer = window.setTimeout(hide, 8500);
            }
        };
        element.addEventListener('pointerenter', () => window.clearTimeout(timer));
        element.addEventListener('pointerleave', allowDismiss);
        element.addEventListener('focusin', () => window.clearTimeout(timer));
        element.addEventListener('focusout', () => window.setTimeout(allowDismiss, 0));
        element.querySelector('[data-notice-dismiss]').addEventListener('click', hide);

        return {
            type,
            show(song) {
                element.querySelector('[data-notice-song]').textContent = song;
                element.hidden = false;
                allowDismiss();
                return `${element.querySelector('[data-notice-title]').textContent}. ${song}`;
            }
        };
    });
    remember();

    return function updateMusicNotices(latest) {
        if (!latest || document.querySelector('dialog[open]')) return false;
        const announcements = [];
        for (const card of cards) {
            const current = latest[card.type];
            if (!current || current.id <= seen[card.type]) continue;
            seen[card.type] = current.id;
            announcements.push(card.show(current.song));
        }
        if (!announcements.length) return false;
        status.textContent = announcements.join(' ');
        remember();
        return true;
    };
}
