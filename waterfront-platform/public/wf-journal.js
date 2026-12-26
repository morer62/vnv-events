// The editor never interprets user input as HTML.
function wfPreview(target, value) {
    target.replaceChildren();
    let group;
    for (const line of value.split(/\r\n?|\n/)) {
        const text = line.trim();
        if (!text) { group = null; continue; }
        const tag = text.startsWith('- ') ? 'ul' : 'p';
        if (group?.localName !== tag) {
            group = target.appendChild(document.createElement(tag));
        }
        const node = tag === 'ul' ? group.appendChild(document.createElement('li')) : group;
        if (tag === 'p' && node.hasChildNodes()) node.appendChild(document.createElement('br'));
        const content = tag === 'ul' ? text.slice(2) : text;
        let position = 0;
        for (const match of content.matchAll(/\*\*([^*]+)\*\*|\*([^*]+)\*/gu)) {
            node.append(content.slice(position, match.index));
            const formatted = document.createElement(match[2] ? 'em' : 'strong');
            formatted.textContent = match[1] || match[2];
            node.append(formatted);
            position = match.index + match[0].length;
        }
        node.append(content.slice(position));
    }
}

for (const editor of document.querySelectorAll('[data-wf-editor]')) {
    const bar = editor.querySelector('.wf-rich-bar');
    const field = editor.querySelector('textarea');
    const preview = editor.querySelector('.wf-rich-preview');
    const count = editor.querySelector('[data-wf-count]');
    if (count) {
        const format = new Intl.NumberFormat('en-US');
        const updateCount = () => {
            const used = field.value.length;
            const left = field.maxLength - used;
            count.textContent = `${format.format(used)} / ${format.format(field.maxLength)} · ${format.format(left)} left`;
            count.classList.toggle('is-near-limit', left <= 100);
        };
        updateCount();
        field.addEventListener('input', updateCount);
    }
    bar.hidden = false;
    field.addEventListener('input', () => {
        if (!preview.hidden) wfPreview(preview, field.value);
    });
    bar.addEventListener('click', event => {
        const button = event.target.closest('button[data-wf-format]');
        if (!button) return;
        const action = button.dataset.wfFormat;
        if (action === 'preview') {
            preview.hidden = !preview.hidden;
            button.setAttribute('aria-expanded', String(!preview.hidden));
            if (!preview.hidden) wfPreview(preview, field.value);
            return;
        }
        let start = field.selectionStart, end = field.selectionEnd;
        const value = field.value;
        let replacement, selectStart, selectEnd;
        if (action === 'list') {
            start = start === 0 ? 0 : value.lastIndexOf('\n', start - 1) + 1;
            const next = value.indexOf('\n', Math.max(start, end - 1));
            end = next === -1 ? value.length : next;
            const lines = value.slice(start, end).split('\n');
            const remove = lines.every(line => line.startsWith('- '));
            replacement = lines.map(line => remove ? line.slice(2) : line.startsWith('- ') ? line : '- ' + line).join('\n');
            selectStart = lines.length > 1 ? start : start + replacement.length;
            selectEnd = start + replacement.length;
        } else {
            const marker = action === 'bold' ? '**' : '*';
            const selected = value.slice(start, end);
            const wrapped = value.slice(0,start).endsWith(marker) && value.slice(end).startsWith(marker);
            if (wrapped) {
                start -= marker.length;
                end += marker.length;
                replacement = selected;
                selectStart = start;
            } else {
                replacement = marker + selected + marker;
                selectStart = start + marker.length;
            }
            selectEnd = selectStart + selected.length;
        }
        field.focus();
        if (value.length - (end - start) + replacement.length > field.maxLength) return;
        field.setRangeText(replacement, start, end);
        field.setSelectionRange(selectStart, selectEnd);
        field.dispatchEvent(new Event('input', {bubbles:true}));
    });
}

const photoViewer = document.getElementById('wf-photo-viewer');
if (photoViewer?.showModal) {
    const dialog = photoViewer;
    const image = dialog.querySelector('img');
    const caption = dialog.querySelector('[aria-live]');
    const error = dialog.querySelector('[data-photo-error]');
    const navigation = dialog.querySelector('figcaption');
    const photoSelector = [
        'a[data-wf-photo]', 'img[data-wf-photo-preview]', 'img.wf-partner-image', 'img.wf-partner-logo',
        'img[src^="?view=application-photo&"]', 'img[src^="?view=profile-photo&"]',
        'img[src^="?view=sponsor-photo&"]', 'img[src^="?view=service-photo&"]',
        'img[src^="?view=experience-photo&"]', 'img[src^="?view=photo&"]'
    ].join(',');
    let photos = [];
    let current = 0;
    let startX = null;
    function triggerFor(element) {
        // Map portraits belong to the bubble or profile link.
        if (element.closest('.wf-map-face')) return null;
        return element.closest('a[data-wf-photo]') || element.closest(photoSelector);
    }
    for (const item of document.querySelectorAll(photoSelector)) {
        if (triggerFor(item) !== item || item.closest('.chat-card')) continue;
        item.setAttribute('aria-haspopup', 'dialog');
        if (item.tagName === 'IMG') {
            item.tabIndex = 0;
            item.title = 'Enlarge photo';
        }
    }
    function show(index) {
        current = (index + photos.length) % photos.length;
        const selected = photos[current];
        image.alt = selected.dataset.wfPhoto || selected.alt || 'Club photo';
        error.hidden = true;
        image.src = selected.href || selected.currentSrc || selected.src;
        caption.textContent = (current + 1) + ' / ' + photos.length;
    }
    function open(event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const photo = triggerFor(event.target);
        if (!photo || photo.hidden || (!photo.href && !photo.getAttribute('src'))) return;
        if (event.type === 'keydown' && (photo.tagName !== 'IMG' || !['Enter', ' '].includes(event.key))) return;
        event.preventDefault();
        event.stopPropagation();
        const gallery = photo.closest('[data-wf-gallery]');
        photos = gallery ? Array.from(gallery.querySelectorAll(photoSelector)).filter(item => triggerFor(item) === item) : [photo];
        dialog.setAttribute('aria-label', gallery?.getAttribute('aria-label') || 'Photo viewer');
        navigation.hidden = photos.length < 2;
        show(photos.indexOf(photo));
        dialog.showModal();
    }
    document.addEventListener('click', open, true);
    document.addEventListener('keydown', open, true);
    image.addEventListener('error', () => { error.hidden = false; });
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
        image.removeAttribute('src');
        image.alt = '';
        photos = [];
        startX = null;
    });
    dialog.querySelectorAll('[data-slide]').forEach(button => button.addEventListener('click', () => show(current + Number(button.dataset.slide))));
    dialog.addEventListener('keydown', event => {
        if (photos.length > 1 && (event.key === 'ArrowRight' || event.key === 'ArrowLeft')) {
            event.preventDefault();
            show(current + (event.key === 'ArrowRight' ? 1 : -1));
        }
    });
    image.addEventListener('touchstart', event => {
        startX = event.touches.length === 1 ? event.touches[0].clientX : null;
    }, {passive: true});
    image.addEventListener('touchend', event => {
        if (startX === null || photos.length < 2) return;
        const distance = event.changedTouches[0].clientX - startX;
        startX = null;
        if (Math.abs(distance) > 50) show(current + (distance < 0 ? 1 : -1));
    });
}

for (const button of document.querySelectorAll('[data-wf-remove-photo]')) {
    button.form.addEventListener('submit', event => {
        if (!window.confirm('Remove ' + button.dataset.wfRemovePhoto.toLowerCase() + ' from your profile?')) {
            event.preventDefault();
        }
    });
}

// Profile shortcuts also work when opened across views (organization → owner).
function openProfileEditor(id, slot) {
    const details = document.getElementById(id);
    if (!details?.matches('.wf-atelier-page details.wf-profile-editor')) return;
    details.open = true;
    if (slot && id === 'wf-edit-photos') details.querySelector('select[name="slot"]').value = slot;
    details.querySelector('summary').focus({preventScroll:true});
}
for (const link of document.querySelectorAll('.wf-atelier-page [data-wf-open]')) {
    link.addEventListener('click', event => {
        if (!event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey)
            openProfileEditor(link.dataset.wfOpen, link.dataset.wfSlot);
    });
}
if (location.hash === '#wf-edit-photos') openProfileEditor('wf-edit-photos','1');
if (location.hash === '#wf-edit-organization') openProfileEditor('wf-edit-organization');

for (const button of document.querySelectorAll('[data-wf-map]')) {
    button.hidden = false;
    button.addEventListener('click', () => {
        const frame = document.createElement('iframe');
        frame.title = 'Venue map';
        frame.referrerPolicy = 'no-referrer';
        frame.src = 'https://www.google.com/maps?output=embed&q=' + encodeURIComponent(button.dataset.wfMap);
        button.replaceWith(frame);
    });
}
