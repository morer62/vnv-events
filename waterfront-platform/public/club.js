const filters = [...document.querySelectorAll('[data-category]')];
const activities = [...document.querySelectorAll('[data-activity]')];
const empty = document.getElementById('filter-empty');

function renderActivities() {
    const selected = new Set(filters.filter(input => input.checked).map(input => input.dataset.category));
    for (const item of activities) item.hidden = !selected.has(item.dataset.activity);
    if (empty) empty.hidden = activities.some(item => !item.hidden);
}
for (const filter of filters) filter.addEventListener('change', renderActivities);
if (filters.length) renderActivities();

for (const toggle of document.querySelectorAll('[data-password-toggle]')) {
    const input = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!input) continue;
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(show));
        toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
    input.form?.addEventListener('submit', () => { input.type = 'password'; });
}

const shell = document.querySelector('[data-panel-shell]');
if (shell) {
    const toggle = shell.querySelector('[data-panel-toggle]');
    const overlay = shell.querySelector('.wf-scrim');
    const closeButtons = shell.querySelectorAll('[data-panel-close]');
    const mobile = matchMedia('(max-width: 991.98px)');
    const navigation = document.getElementById('wf-sidebar');
    const mainContent = shell.querySelector('#main');
    const account = shell.querySelector('.wf-account');
    const sync = () => {
        const drawer = mobile.matches && shell.classList.contains('sidebar-open');
        toggle.setAttribute('aria-expanded', String(mobile.matches ? drawer : !shell.classList.contains('sidebar-collapsed')));
        overlay.hidden = !drawer;
        mainContent.inert = drawer;
        document.body.style.overflow = drawer ? 'hidden' : '';
    };
    const close = () => { shell.classList.remove('sidebar-open'); sync(); toggle.focus(); };
    shell.dataset.navReady = '';
    toggle.addEventListener('click', () => {
        if (mobile.matches) {
            if (shell.classList.contains('sidebar-open')) close();
            else { shell.classList.add('sidebar-open'); sync(); navigation.querySelector('a')?.focus(); }
        } else { shell.classList.toggle('sidebar-collapsed'); sync(); }
    });
    closeButtons.forEach(button => button.addEventListener('click', close));
    mobile.addEventListener('change', () => { shell.classList.remove('sidebar-open', 'sidebar-collapsed'); sync(); });
    document.addEventListener('keydown', event => {
        if (event.key === 'Tab' && mobile.matches && shell.classList.contains('sidebar-open')) {
            const focusable = [...navigation.querySelectorAll('a, button, summary')]
                .filter(item => !item.hidden && item.getClientRects().length > 0);
            const first = focusable[0];
            const last = focusable.at(-1);
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
        }
        if (event.key !== 'Escape') return;
        if (shell.classList.contains('sidebar-open')) close();
        else if (account.open) { account.open = false; account.querySelector('summary').focus(); }
    });
    sync();
}
