const mobilePanel = document.querySelector('[data-mobile-tabs]');
if (mobilePanel && window.ReactNativeWebView) {
    window.ReactNativeWebView.postMessage(mobilePanel.dataset.mobileTabs);
}
const stripeHandoff = document.querySelector('a[data-wf-stripe-handoff]');
if (stripeHandoff && new URL(stripeHandoff.href).origin === 'https://checkout.stripe.com') {
    window.location.replace(stripeHandoff.href);
}

const checkoutForms = [...document.querySelectorAll('form.wf-annual-checkout')];
const checkoutFeedback = document.querySelector('[data-wf-checkout-feedback]');
if (checkoutForms.length && checkoutFeedback) {
    const controls = checkoutForms.map(form => form.querySelector('button[type="submit"]'));
    const labels = controls.map(control => control.textContent);
    const retrySeconds = Number(checkoutFeedback.dataset.wfRetryAfter || 0);
    const allowedAt = Date.now() + retrySeconds * 1000;
    let opening = false;
    function renderCheckout() {
        const waiting = Math.max(0, Math.ceil((allowedAt - Date.now()) / 1000));
        controls.forEach((control,index) => {
            control.disabled = opening || waiting > 0;
            control.textContent = opening ? 'Opening checkout…' : labels[index];
        });
        checkoutFeedback.textContent = opening ? 'Opening secure checkout. If nothing opens, reload My Membership before retrying.'
            : waiting ? `Try again in about ${waiting} seconds. The payment button will re-enable automatically.`
            : retrySeconds ? 'You can try checkout again now.' : '';
        if (!opening && waiting > 0) window.setTimeout(renderCheckout, waiting * 1000);
    }
    for (const form of checkoutForms) form.addEventListener('submit',event => {
        if (opening || Date.now() < allowedAt) { event.preventDefault(); return; }
        opening = true;
        form.setAttribute('aria-busy','true');
        renderCheckout();
    });
    window.addEventListener('pageshow',event => {
        if (!event.persisted) return;
        opening = false;
        for (const form of checkoutForms) form.removeAttribute('aria-busy');
        renderCheckout();
    });
    renderCheckout();
}

const filters = [...document.querySelectorAll('[data-category]')];
const activities = [...document.querySelectorAll('[data-activity]')];
const empty = document.getElementById('filter-empty');

const usd = new Intl.NumberFormat('en-US', {style:'currency', currency:'USD'});
for (const field of document.querySelectorAll('[data-wf-usd]')) {
    const min = Number(field.dataset.minCents);
    const max = Number(field.dataset.maxCents);
    const message = 'Enter a USD amount with up to two decimal places, such as $1,234.56.';
    field.addEventListener('beforeinput', event => {
        if (event.inputType !== 'insertText' || event.isComposing) return;
        const point = field.value.indexOf('.');
        const start = field.selectionStart;
        const end = field.selectionEnd;
        if (event.data === '.' && point >= 0 && start === end) {
            event.preventDefault();
            field.setSelectionRange(point + 1, point + 1);
        } else if (point >= 0 && start > point && start === end && /^\d$/.test(event.data)) {
            // Replace the padded cent digit as the user types.
            if (start === field.value.length) event.preventDefault();
            else field.setSelectionRange(start, start + 1);
        }
    });
    field.addEventListener('input', event => {
        const raw = field.value.trim();
        const cursor = field.selectionStart;
        const point = raw.indexOf('.');
        field.setCustomValidity('');
        if (!raw || raw === '$' || (event.inputType?.startsWith('delete') && raw === '$.00')) {
            field.value = '';
            return;
        }
        const editing = (event.inputType === 'insertText' && event.data?.length === 1) || event.inputType?.startsWith('delete');
        const value = editing ? raw.replaceAll(',', '') : raw;
        const match = value.match(/^\$?(\d*|\d{1,3}(?:,\d{3})+)(?:\.(\d{0,2}))?$/);
        if (!match || (!match[1] && point < 0)) {
            field.setCustomValidity(message);
            return;
        }
        const dollars = match[1].replaceAll(',', '');
        const cents = Number(dollars) * 100 + Number((match[2] || '').padEnd(2, '0'));
        if (cents > max || cents < min) {
            field.setCustomValidity(`Enter an amount between ${usd.format(min / 100)} and ${usd.format(max / 100)}.`);
            if (cents > max) return;
        }
        field.value = usd.format(cents / 100);
        const decimal = field.value.indexOf('.');
        if (point >= 0 && cursor > point) {
            const position = decimal + cursor - point;
            field.setSelectionRange(position, position);
        } else {
            const remaining = raw.slice(cursor, point < 0 ? raw.length : point).replace(/\D/g, '').length;
            let position = decimal;
            for (let i = 0; i < remaining && position > 1; i++) {
                position--;
                if (field.value[position] === ',') position--;
            }
            field.setSelectionRange(position, position);
        }
    });
    if (field.value) field.dispatchEvent(new Event('input'));
}

for (const [index, input] of document.querySelectorAll('[data-wf-address]').entries()) {
    const panel = document.createElement('div');
    panel.className = 'wf-address-suggestions';
    panel.hidden = true;
    const list = document.createElement('ul');
    list.id = 'wf-address-options-' + index;
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', 'Address suggestions');
    const attribution = document.createElement('span');
    attribution.translate = false;
    attribution.textContent = 'Google Maps';
    panel.append(list, attribution);
    input.after(panel);
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);

    let timer, request;
    let active = -1;
    function clear() {
        clearTimeout(timer);
        request?.abort();
        active = -1;
        panel.hidden = true;
        list.replaceChildren();
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
    }
    function select(option) {
        input.value = option.textContent;
        clear();
        input.dispatchEvent(new Event('change', {bubbles: true}));
    }
    async function suggest(value) {
        request = new AbortController();
        const signal = request.signal;
        try {
            const response = await fetch('index.php?view=address-suggestions', {
                method: 'POST', credentials: 'same-origin', signal,
                body: new URLSearchParams({csrf: input.form.elements.csrf.value, location: value}),
            });
            if (!response.ok) return;
            const {suggestions} = await response.json();
            if (signal.aborted || input.value.trim() !== value || document.activeElement !== input) return;
            for (const {value: address} of suggestions) {
                if (address.length > input.maxLength) continue;
                const option = document.createElement('li');
                option.id = list.id + '-' + list.children.length;
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                option.textContent = address;
                list.append(option);
            }
            if (!list.children.length) return;
            panel.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        } catch { /* The field remains editable when Google Places is unavailable. */ }
    }
    clear();
    input.addEventListener('input', () => {
        clear();
        const value = input.value.trim();
        if (value.length >= 3) timer = setTimeout(() => suggest(value), 300);
    });
    input.addEventListener('blur', clear);
    input.addEventListener('keydown', event => {
        if (panel.hidden || event.isComposing) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            clear();
        } else if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            select(list.children[active]);
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const count = list.children.length;
            active = event.key === 'ArrowDown' ? (active + 1) % count : (active <= 0 ? count - 1 : active - 1);
            for (const [i, option] of [...list.children].entries()) option.setAttribute('aria-selected', String(i === active));
            input.setAttribute('aria-activedescendant', list.children[active].id);
            list.children[active].scrollIntoView({block: 'nearest'});
        }
    });
    list.addEventListener('pointerdown', event => event.preventDefault());
    list.addEventListener('click', event => {
        const option = event.target.closest('[role="option"]');
        if (option) select(option);
    });
}

for (const account of document.querySelectorAll('[data-wf-partner-account]')) {
    const prefill = () => {
        const profile = account.selectedOptions[0]?.dataset;
        for (const name of ['name','summary','website']) {
            const field = account.form?.elements.namedItem(name);
            if (!field || !profile || (field.value && field.value !== field.dataset.lastPrefill)) continue;
            field.value = field.dataset.lastPrefill = profile[name] || '';
        }
    };
    account.addEventListener('change', prefill);
    prefill();
}
for (const input of document.querySelectorAll('[data-wf-invite-program]')) {
    const fields = input.form?.querySelector('[data-wf-invite-organization]');
    if (!fields) continue;
    const sync = () => {
        fields.hidden = fields.disabled = input.value !== 'sponsor';
        for (const field of fields.querySelectorAll('[data-wf-required]')) field.required = !fields.disabled;
    };
    input.addEventListener('change', sync);
    sync();
}
const invite = document.querySelector('[data-wf-application-invite]');
if (invite && typeof invite.showModal === 'function') {
    const entry = document.querySelector('[data-wf-application-entry]');
    invite.querySelectorAll('[data-wf-invite-close]').forEach(button => {
        button.addEventListener('click', () => invite.close());
    });
    invite.addEventListener('close', () => entry?.focus({preventScroll: true}));
    invite.showModal();
}

const guide = document.querySelector('[data-wf-onboarding]');
const applicationDialog = document.getElementById('wf-application-dialog');
if (guide && applicationDialog && typeof applicationDialog.showModal === 'function') {
    const content = guide.querySelector('[data-wf-onboarding-content]');
    const navigation = [...applicationDialog.querySelectorAll('[data-wf-step-link]')];
    const rate = content.querySelector('[data-wf-application-rate]');
    const progress = applicationDialog.querySelector('[data-wf-application-progress]');
    const steps = [...content.querySelectorAll('[data-wf-application-step]')];
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'button';
    trigger.textContent = guide.querySelector('summary').textContent;
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-controls', applicationDialog.id);
    guide.before(trigger);
    progress.parentElement.append(content);
    guide.hidden = true;

    let current = guide.dataset.wfOnboarding;
    function showStep(number) {
        const step = steps.find(item => item.dataset.wfApplicationStep === number);
        if (!step) return;
        current = number;
        for (const item of steps) item.hidden = item !== step;
        if (rate) rate.hidden = number === '1';
        for (const link of navigation) {
            const index = link.dataset.wfStepLink;
            const available = steps.some(item => item.dataset.wfApplicationStep === index);
            link.disabled = !available || Number(index) >= Number(number);
            link.closest('li').classList.toggle('is-done', Number(index) < Number(number));
            if (index === number) link.closest('li').setAttribute('aria-current', 'step');
            else link.closest('li').removeAttribute('aria-current');
        }
        progress.textContent = `Step ${number} of ${navigation.length}`;
        applicationDialog.scrollTop = 0;
        const heading = step.querySelector('h3');
        heading.tabIndex = -1;
        heading.focus({preventScroll: true});
    }
    function openApplication() {
        if (!applicationDialog.open) applicationDialog.showModal();
        showStep(current);
    }
    trigger.addEventListener('click', openApplication);
    document.querySelector('[data-wf-edit-application]')?.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        openApplication();
    });
    applicationDialog.querySelectorAll('[data-wf-onboarding-close]').forEach(button => {
        button.hidden = false;
        button.addEventListener('click', () => applicationDialog.close());
    });
    applicationDialog.addEventListener('close', () => trigger.focus({preventScroll: true}));
    for (const link of navigation) link.addEventListener('click', () => showStep(link.dataset.wfStepLink));
    for (const back of content.querySelectorAll('[data-wf-application-back]')) back.hidden = false;
    const file = content.querySelector('input[name="photo"]');
    if (file) {
        const preview = content.querySelector('[data-wf-photo-preview]');
        const placeholder = content.querySelector('[data-wf-photo-placeholder]');
        const original = preview.getAttribute('src');
        let objectUrl;
        file.addEventListener('change', () => {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            const photo = file.files[0];
            const valid = photo && photo.size <= 6 * 1024 * 1024 && ['image/png','image/jpeg','image/webp'].includes(photo.type);
            file.setCustomValidity(photo && !valid ? 'Choose a JPEG, PNG or WebP image up to 6 MB.' : '');
            objectUrl = valid ? URL.createObjectURL(photo) : null;
            if (objectUrl || original) preview.src = objectUrl || original;
            preview.hidden = !(original || objectUrl);
            placeholder.hidden = !preview.hidden;
        });
    }
    content.addEventListener('click', event => {
        const back = event.target.closest('[data-wf-application-back]');
        if (back) showStep(back.dataset.wfApplicationBack);
    });
    if (guide.hasAttribute('data-wf-onboarding-resume')) {
        openApplication();
        const url = new URL(location.href);
        url.searchParams.delete('application');
        history.replaceState(history.state, '', url);
    }
}

function renderActivities() {
    const selected = new Set(filters.filter(input => input.checked).map(input => input.dataset.category));
    for (const item of activities) item.hidden = !selected.has(item.dataset.activity);
    if (empty) empty.hidden = activities.some(item => !item.hidden);
}
for (const filter of filters) filter.addEventListener('change', renderActivities);
if (filters.length) renderActivities();

for (const trigger of document.querySelectorAll('[data-wf-request-open]')) {
    const dialog = document.getElementById(trigger.dataset.wfRequestOpen);
    if (!dialog) continue;
    const close = dialog.querySelector('[data-wf-request-close]');
    trigger.addEventListener('click', () => { dialog.showModal(); close.focus(); });
    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => trigger.focus({preventScroll:true}));
}

const reportDialog = document.querySelector('[data-wf-report-dialog]');
if (reportDialog && typeof reportDialog.showModal === 'function') {
    const form = reportDialog.querySelector('form');
    const detail = form.elements.message;
    const label = form.querySelector('[data-wf-report-label]');
    const updateDetail = () => {
        detail.required = form.elements.response.value === 'incident';
        label.textContent = detail.required ? 'What happened?' : 'Anything you’d like to share? (optional)';
    };
    form.addEventListener('change', updateDetail);
    updateDetail();
    for (const button of reportDialog.querySelectorAll('[data-wf-report-close]')) {
        button.addEventListener('click', () => reportDialog.close());
    }
    if (reportDialog.hasAttribute('data-wf-prompt')) {
        reportDialog.addEventListener('close', () => {
            // Dismiss only the invitation. Never send an unfinished message.
            const body = new URLSearchParams({ action:'experience-report-dismiss',
                csrf:form.elements.csrf.value, experience:form.elements.experience.value });
            fetch(location.href, { method:'POST', body, keepalive:true }).catch(() => {});
        }, {once:true});
    }
    if (!document.querySelector('dialog[open]')) reportDialog.showModal();
}

for (const button of document.querySelectorAll('[data-wf-remove-service]')) {
    button.form.addEventListener('submit', event => {
        if (!window.confirm('Remove this service from your portfolio?')) event.preventDefault();
    });
}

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
    for (const inviteLink of shell.querySelectorAll('a[href="#invite-team"], a[href="#invite-member"]')) inviteLink.addEventListener('click', event => {
        const invitation = document.getElementById(inviteLink.hash.slice(1));
        if (!invitation) return;
        event.preventDefault();
        invitation.open = true;
        invitation.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'start' });
        invitation.querySelector('input[name="name"]')?.focus({preventScroll:true});
    });
    const linkedInvitation = document.querySelector(location.hash === '#invite-member' ? '#invite-member' : '#invite-team:target');
    if (linkedInvitation) linkedInvitation.open = true;
    const navGroups = [...navigation.querySelectorAll('.wf-nav-group')];
    navGroups.forEach(group => {
        const heading = group.querySelector('.wf-nav-heading');
        const panel = group.querySelector('.wf-nav-panel');
        heading.addEventListener('click', () => {
            const opening = !group.classList.contains('is-open');
            navGroups.forEach(other => {
                const expanded = opening && other === group;
                other.classList.toggle('is-open', expanded);
                other.querySelector('.wf-nav-heading').setAttribute('aria-expanded', String(expanded));
                other.querySelector('.wf-nav-panel').inert = !expanded;
            });
            if (opening) panel.querySelector('a')?.focus({preventScroll:true});
        });
    });
    const sync = () => {
        const drawer = mobile.matches && shell.classList.contains('sidebar-open');
        if (mobilePanel && window.ReactNativeWebView) {
            window.ReactNativeWebView.postMessage(drawer ? 'panels-open' : 'panels-closed');
        }
        toggle.setAttribute('aria-expanded', String(mobile.matches ? drawer : !shell.classList.contains('sidebar-collapsed')));
        overlay.setAttribute('aria-hidden', String(!drawer));
        overlay.tabIndex = drawer ? 0 : -1;
        mainContent.inert = drawer;
        document.body.style.overflow = drawer ? 'hidden' : '';
    };
    const close = () => { shell.classList.remove('sidebar-open'); sync(); toggle.focus({preventScroll:true}); };
    shell.dataset.navReady = '';
    toggle.addEventListener('click', () => {
        if (mobile.matches) {
            if (shell.classList.contains('sidebar-open')) close();
            else { shell.classList.add('sidebar-open'); sync(); navigation.querySelector('a[aria-current="page"], a.sidebar-link')?.focus({preventScroll:true}); }
        } else { shell.classList.toggle('sidebar-collapsed'); sync(); }
    });
    closeButtons.forEach(button => button.addEventListener('click', close));
    mobile.addEventListener('change', () => { shell.classList.remove('sidebar-open', 'sidebar-collapsed'); sync(); });
    document.addEventListener('keydown', event => {
        if (event.key === 'Tab' && mobile.matches && shell.classList.contains('sidebar-open')) {
            const focusable = [...navigation.querySelectorAll('a, button')]
                .filter(item => !item.hidden && !item.closest('[inert]') && item.getClientRects().length > 0);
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

const providerDialog = document.getElementById('provider-form');
const crmCategory = document.querySelector('[data-wf-crm-category]');
if (crmCategory instanceof HTMLSelectElement) {
    const fields = crmCategory.form.querySelectorAll('[data-wf-crm-profile]');
    const showProfile = () => {
        const profile = crmCategory.selectedOptions[0]?.dataset.profile;
        for (const fieldset of fields) {
            fieldset.hidden = fieldset.dataset.wfCrmProfile !== profile;
            fieldset.disabled = fieldset.hidden;
        }
    };
    crmCategory.addEventListener('change', showProfile);
    showProfile();
}
if (providerDialog instanceof HTMLDialogElement) {
    const openButton = document.querySelector('[data-open-payment-provider]');
    let returnFocus = openButton;
    const openProvider = (trigger) => {
        returnFocus = trigger || openButton;
        if (!providerDialog.open) providerDialog.showModal();
        providerDialog.querySelector('select[name="provider_type"]')?.focus();
    };
    openButton?.addEventListener('click', () => openProvider(openButton));
    providerDialog.querySelectorAll('[data-close-payment-provider]').forEach(button =>
        button.addEventListener('click', () => providerDialog.close()));
    providerDialog.addEventListener('click', event => {
        const bounds = providerDialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
            providerDialog.close();
        }
    });
    providerDialog.addEventListener('close', () => returnFocus?.focus());
    if (providerDialog.dataset.openOnLoad === '1') openProvider(openButton);
}

document.querySelectorAll('.wf-panel :is(.wf-table-wrap,[data-wf-horizontal])').forEach((region, index) => {
    const calendar = region.hasAttribute('data-wf-horizontal');
    const table = region.querySelector(calendar?'.wf-calendar-grid':'table');
    if (!table) return;
    const item = calendar ? 'calendar' : 'table';
    region.id ||= `wf-scroll-table-${index + 1}`;
    const controls = document.createElement('div');
    controls.className = 'wf-table-hint';
    controls.hidden = true;
    const label = document.createElement('span');
    label.textContent = calendar ? 'Swipe or use the arrows to see more days' : 'Swipe or use the arrows to see more columns';
    controls.append(label);
    const scroll = direction => region.scrollBy({
        left: direction * Math.max(160, Math.floor(region.clientWidth * .7)),
        behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
    });
    const buttons = [-1, 1].map(direction => {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = direction < 0 ? '←' : '→';
        button.setAttribute('aria-label', 'Scroll '+item+(direction < 0 ? ' left' : ' right'));
        button.setAttribute('aria-controls', region.id);
        button.addEventListener('click', () => scroll(direction));
        controls.append(button);
        return button;
    });
    const update = () => {
        const limit = region.scrollWidth - region.clientWidth;
        controls.hidden = limit < 2;
        buttons[0].disabled = region.scrollLeft < 1;
        buttons[1].disabled = region.scrollLeft >= limit - 1;
        region.toggleAttribute('data-wf-can-scroll',limit >= 2);
    };
    region.before(controls);
    if (calendar && region.scrollWidth > region.clientWidth + 1) {
        const today = table.querySelector('time[aria-current="date"]')?.closest('.wf-calendar-day');
        if (today) region.scrollLeft = today.getBoundingClientRect().left - table.getBoundingClientRect().left;
    }
    region.addEventListener('keydown', event => {
        if (event.target !== region || event.altKey || event.ctrlKey || event.metaKey || controls.hidden) return;
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        scroll(event.key === 'ArrowLeft' ? -1 : 1);
    });
    region.addEventListener('scroll', update, { passive: true });
    if (typeof ResizeObserver === 'function') {
        const observer = new ResizeObserver(update);
        observer.observe(region);
        observer.observe(table);
    } else {
        window.addEventListener('resize', update);
    }
    update();
});

// Prevent a multipart request above PHP's limit from discarding the entire draft.
document.querySelectorAll('.wf-listing-media').forEach(panel => {
    const cover = panel.querySelector('[name="experience_cover"]');
    const gallery = panel.querySelector('[name="experience_gallery[]"]');
    const warning = panel.querySelector('.wf-media-warning');
    const validate = () => {
        const files = [...cover.files, ...gallery.files];
        const removed = panel.querySelectorAll('input[type=checkbox]:checked:not([value="0"])').length;
        const space = Number(panel.dataset.remaining) + removed;
        let error = '';
        if (files.some(file => file.size > Number(panel.dataset.fileLimit))) {
            error = 'Choose a smaller photo before saving.';
        } else if (files.reduce((total,file) => total + file.size,0) > Number(panel.dataset.batchLimit)) {
            error = 'Choose fewer photos this time. Save the draft and add the rest later.';
        } else if (gallery.files.length > space) {
            error = 'Your gallery has room for ' + space + ' more. Remove a photo or select fewer.';
        }
        const field = gallery.files.length ? gallery : cover;
        cover.setCustomValidity('');
        gallery.setCustomValidity('');
        field.setCustomValidity(error);
        warning.textContent = error;
        warning.hidden = !error;
    };
    panel.addEventListener('change',validate);
});

const connectionSearch = document.querySelector('[data-connection-search]');
if (connectionSearch) {
    const field = connectionSearch.querySelector('input[type="search"]');
    const rows = document.querySelectorAll('[data-connection-name]');
    const empty = document.querySelector('[data-connection-empty]');
    const normalize = value => value.normalize('NFD').replace(/\p{M}/gu,'').toLowerCase().trim();
    const filter = () => {
        const term = normalize(field.value);
        let count = 0;
        for (const row of rows) {
            row.hidden = !normalize(row.dataset.connectionName).includes(term);
            if (!row.hidden) count++;
        }
        empty.hidden = count > 0;
    };
    field.addEventListener('input', filter);
    filter();
}

// A club conversation stays scoped to its event and account on the server.
const clubThread = document.querySelector('[data-club-thread]');
if (clubThread) {
    const feed = new URL(window.location.href);
    feed.searchParams.set('feed','1');
    const isAdmin = clubThread.dataset.admin === '1';
    const peer = clubThread.dataset.peer;
    const scrollToLatest = () => { clubThread.scrollTop = clubThread.scrollHeight; };
    scrollToLatest();
    async function readClubMessages() {
        try {
            if (document.hidden) return;
            const response = await fetch(feed,{cache:'no-store',credentials:'same-origin'});
            if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
            const messages = await response.json();
            const count = clubThread.querySelectorAll('[data-chat-id]').length;
            if (messages.length === count) return;
            const atEnd = clubThread.scrollHeight - clubThread.scrollTop - clubThread.clientHeight < 40;
            clubThread.querySelector('[data-wf-chat-empty]')?.remove();
            for (const item of messages.slice(count)) {
                const own = Boolean(Number(item.from_club)) === isAdmin;
                const line = document.createElement('article');
                line.dataset.chatId = String(clubThread.querySelectorAll('[data-chat-id]').length);
                line.className = 'chat-bubble ' + (own ? 'me' : 'them');
                if (!own) {
                    const name = document.createElement('div');
                    name.className = 'sender-info';
                    name.textContent = peer;
                    line.append(name);
                }
                const body = document.createElement('div');
                body.className = 'chat-message-text';
                body.textContent = item.body;
                const time = document.createElement('div');
                time.className = 'timestamp';
                time.textContent = new Date(Number(item.created_at) * 1000).toLocaleTimeString('en-US', {timeZone:'America/New_York',hour:'2-digit',minute:'2-digit'});
                line.append(body,time);
                clubThread.append(line);
            }
            if (atEnd) scrollToLatest();
        } catch {
            // Keep the conversation visible while the connection recovers.
        } finally {
            window.setTimeout(readClubMessages,5000);
        }
    }
    window.setTimeout(readClubMessages,5000);
}
