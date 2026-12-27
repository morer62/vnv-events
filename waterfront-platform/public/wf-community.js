(() => {
    const canvas = document.querySelector('#wf-map');
    if (!canvas || !window.L) return;
    const page = canvas.closest('.wf-community');
    const { cities, profiles, unplaced, categories } = JSON.parse(canvas.dataset.map);
    const center = page.querySelector('[data-center]');
    const initialCenter = center.value;
    const radius = page.querySelector('[data-radius]');
    const category = page.querySelector('[data-category]');
    const date = page.querySelector('[data-date]');
    const clearDate = page.querySelector('[data-clear-date]');
    const followed = page.querySelector('[data-followed]');
    const buttons = page.querySelectorAll('[data-kind]');
    const list = page.querySelector('[data-profiles]');
    const preview = page.querySelector('#wf-map-preview');
    const previewList = preview.querySelector('[data-preview-list]');
    const closePreview = preview.querySelector('[data-close-preview]');
    const recenter = page.querySelector('[data-recenter]');
    let selected = null;
    const map = L.map(canvas, { zoomSnap: .25, zoomDelta: .5, minZoom: 5, maxZoom: 17, scrollWheelZoom: false });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    const circle = L.circle([0, 0], { color: '#20564c', weight: 1.5, fillOpacity: .06, interactive: false });
    const markers = L.layerGroup().addTo(map);
    let kind = 'all';
    let fitting = false;

    function position(city) {
        return L.latLng(cities[city][1], cities[city][2]);
    }

    function portrait(profile) {
        const face = document.createElement('span');
        face.className = 'wf-map-face ' + profile.type;
        face.setAttribute('aria-hidden', 'true');
        face.textContent = profile.name.trim().slice(0, 1).toUpperCase();
        if (profile.photo) {
            const image = document.createElement('img');
            image.alt = '';
            image.addEventListener('error', () => image.remove(), { once: true });
            image.src = profile.photo;
            face.append(image);
        }
        return face;
    }

    function profileLink(profile) {
        const link = document.createElement('a');
        link.href = profile.url;
        link.className = 'wf-map-profile ' + profile.type;
        const title = document.createElement('span');
        title.className = 'wf-map-type';
        title.textContent = profile.type === 'experience' ? categories[profile.category]
            : profile.type === 'member' ? 'Member' : (profile.following ? 'Vendor · Following' : 'Vendor');
        const name = document.createElement('strong');
        name.textContent = profile.name;
        const label = document.createElement('small');
        const place = profile.city ? profile.city + ' · ' + profile.miles.toFixed(1) + ' mi' : '';
        label.textContent = [profile.date, place].filter(Boolean).join(' · ');
        const details = document.createElement('span');
        details.className = 'wf-map-details';
        details.append(title, name);
        if (label.textContent) details.append(label);
        link.append(portrait(profile), details);
        return link;
    }

    function dismissPreview(restoreFocus = false) {
        if (!selected) return;
        selected.setAttribute('aria-expanded', 'false');
        if (restoreFocus) selected.focus({ preventScroll: true });
        selected = null;
        preview.hidden = true;
        previewList.replaceChildren();
    }

    function addMarker({ city, group }) {
        const type = group.every(p => p.type === group[0].type) ? group[0].type : 'mixed';
        const bubble = document.createElement('span');
        bubble.className = 'wf-map-bubble';
        bubble.append(portrait(group[0]));
        if (group.length > 1) {
            const count = document.createElement('span');
            count.className = 'wf-map-count';
            count.textContent = group.length;
            bubble.append(count);
        }
        const icon = L.divIcon({ className: 'wf-map-marker ' + type, html: bubble, iconSize: [52, 52] });
        const label = group.length === 1 ? group[0].name : group.length + ' nearby listings';
        const marker = L.marker(position(city), { icon, title: label, autoPanOnFocus: false }).addTo(markers);
        const element = marker.getElement();
        element.setAttribute('aria-label', label);
        element.setAttribute('aria-controls', preview.id);
        element.setAttribute('aria-expanded', 'false');
        marker.on('click', () => {
            if (selected === element) return dismissPreview(true);
            dismissPreview();
            selected = element;
            selected.setAttribute('aria-expanded', 'true');
            previewList.replaceChildren(...group.map(profileLink));
            preview.hidden = false;
            previewList.scrollTop = 0;
            previewList.querySelector('a').focus({ preventScroll: true });
        });
        element.addEventListener('keydown', event => {
            if (event.key === ' ') {
                event.preventDefault();
                marker.fire('click');
            }
        });
    }

    function matches(entry) {
        if (kind !== 'all' && entry.type !== kind) return false;
        if (followed?.checked && !entry.following) return false;
        if (date.value && entry.day !== date.value) return false;
        if (!category.value) return true;
        return entry.type === 'sponsor' ? entry.categories.includes(category.value) : entry.category === category.value;
    }

    function refresh() {
        const bounds = map.getBounds();
        const groups = [];
        dismissPreview();
        recenter.hidden = radius.value !== '0';
        const origin = radius.value === '0' ? map.getCenter() : position(center.value);
        const visible = profiles.filter(matches).map(profile => ({
            ...profile, miles: origin.distanceTo(position(profile.city)) / 1609.344
        })).filter(profile => bounds.contains(position(profile.city)) && (radius.value === '0' || profile.miles <= Number(radius.value)))
            .sort((a, b) => a.miles - b.miles);
        markers.clearLayers();
        // Keep nearby city centers tappable even on a narrow phone.
        for (const profile of visible) {
            const point = map.latLngToContainerPoint(position(profile.city));
            const nearby = groups.find(item => item.point.distanceTo(point) < 62);
            if (nearby) nearby.group.push(profile);
            else groups.push({ city: profile.city, point, group: [profile] });
        }
        groups.forEach(addMarker);
        list.replaceChildren(...visible.map(profileLink));
        page.querySelector('[data-count]').textContent = visible.length + (visible.length === 1 ? ' match' : ' matches') + ' nearby';
        const other = unplaced.filter(matches);
        const empty = page.querySelector('[data-empty]');
        empty.hidden = visible.length !== 0 || other.length !== 0;
        empty.querySelector('p').textContent = date.value
            ? 'No experiences match this date and your filters. Try another day or clear the filters.'
            : 'No matches in this area. Try a wider radius or reset your filters.';
        page.querySelector('[data-unplaced]').hidden = other.length === 0;
        page.querySelector('[data-unplaced-list]').replaceChildren(...other.map(profileLink));
    }

    function fit() {
        fitting = true;
        const point = position(center.value);
        if (radius.value === '0') {
            circle.remove();
            map.setView(point, map.getZoom(), { animate: false });
        } else {
            circle.setLatLng(point).setRadius(Number(radius.value) * 1609.344).addTo(map);
            map.fitBounds(circle.getBounds(), { padding: [32, 32], animate: false });
        }
        fitting = false;
        refresh();
    }

    map.setView(position(center.value), 11, { animate: false });
    fit();
    map.on('dragstart zoomstart', () => {
        if (fitting) return;
        radius.value = '0';
        circle.remove();
    });
    map.on('moveend', () => { if (!fitting) refresh(); });
    map.on('click dragstart zoomstart', () => dismissPreview());
    closePreview.addEventListener('click', () => dismissPreview(true));
    page.addEventListener('keydown', event => {
        if (event.key === 'Escape' && selected) dismissPreview(true);
    });
    recenter.addEventListener('click', () => {
        radius.value = '10';
        fit();
    });
    page.querySelector('[data-share-city]')?.addEventListener('click', () => {
        const preference = page.querySelector('.wf-map-preference');
        preference.open = true;
        preference.scrollIntoView({ block: 'nearest' });
        preference.querySelector('select').focus();
    });
    center.addEventListener('change', fit);
    radius.addEventListener('change', fit);
    function selectKind(value, resetArea = false) {
        kind = value;
        buttons.forEach(item => item.setAttribute('aria-pressed', String(item.dataset.kind === kind)));
        if (kind !== 'experience') date.value = '';
        if (kind === 'member' || kind === 'all') {
            category.value = '';
            if (followed) followed.checked = false;
        }
        page.querySelector('[data-date-field]').hidden = kind === 'member' || kind === 'sponsor';
        page.querySelector('[data-category-field]').hidden = kind === 'member';
        if (followed) {
            followed.closest('label').hidden = kind === 'member';
            followed.nextElementSibling.textContent = kind === 'experience' ? 'From vendors I follow' : 'Vendors I follow';
        }
        clearDate.hidden = !date.value;
        if (resetArea) fit();
        else refresh();
    }
    buttons.forEach(button => button.addEventListener('click', () => selectKind(button.dataset.kind)));
    category.addEventListener('change', refresh);
    date.addEventListener('change', () => selectKind(date.value ? 'experience' : kind));
    clearDate.addEventListener('click', () => {
        date.value = '';
        date.focus({ preventScroll: true });
        selectKind(kind);
    });
    page.querySelector('[data-reset]').addEventListener('click', () => {
        center.value = initialCenter;
        radius.value = '10';
        selectKind('all', true);
    });
    followed?.addEventListener('change', refresh);
    new ResizeObserver(() => map.invalidateSize({ pan: false })).observe(canvas);
})();
