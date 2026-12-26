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

for (const gallery of document.querySelectorAll('[data-wf-gallery]')) {
    const dialog = gallery.querySelector('dialog');
    if (!dialog?.showModal) continue;
    const image = dialog.querySelector('img');
    const caption = dialog.querySelector('[aria-live]');
    const photos = Array.from(gallery.querySelectorAll('a[data-wf-photo]'));
    let current = 0;
    function show(index) {
        current = (index + photos.length) % photos.length;
        image.src = photos[current].href;
        image.alt = photos[current].dataset.wfPhoto;
        caption.textContent = (current + 1) + ' / ' + photos.length;
    }
    photos.forEach((photo, index) => photo.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        show(index);
        dialog.showModal();
    }));
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
    dialog.querySelectorAll('[data-slide]').forEach(button => button.addEventListener('click', () => show(current + Number(button.dataset.slide))));
    dialog.addEventListener('keydown', event => {
        if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') show(current + (event.key === 'ArrowRight' ? 1 : -1));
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
