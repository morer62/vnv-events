(() => {
    const canvas = document.querySelector('#wf-map');
    if (!canvas || !window.L) return;
    const page = canvas.closest('.wf-community');
    const { cities, profiles, unplaced, categories } = JSON.parse(canvas.dataset.map);
    const center = page.querySelector('[data-center]');
    const radius = page.querySelector('[data-radius]');
    const category = page.querySelector('[data-category]');
    const followed = page.querySelector('[data-followed]');
    const buttons = page.querySelectorAll('[data-kind]');
    const list = page.querySelector('[data-profiles]');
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
        link.append(title, name);
        if (label.textContent) link.append(label);
        return link;
    }

    function addMarker(city, group) {
        const single = group.length === 1;
        const type = group.every(p => p.type === group[0].type) ? group[0].type : 'mixed';
        const text = document.createElement('span');
        text.textContent = single ? (type === 'experience' ? '✦' : group[0].name.trim().slice(0, 1).toUpperCase()) : String(group.length);
        const icon = L.divIcon({ className: 'wf-map-marker ' + type, html: text, iconSize: [46, 46] });
        const label = single ? group[0].name : group.length + ' listings in ' + city;
        const marker = L.marker(position(city), { icon, title: label }).addTo(markers);
        marker.getElement().setAttribute('aria-label', label);
        if (single) {
            marker.on('click', () => window.location.assign(group[0].url));
        } else {
            const popup = document.createElement('div');
            popup.className = 'wf-map-group';
            popup.append(...group.map(profileLink));
            marker.bindPopup(popup, { maxHeight: 220, maxWidth: 240, autoPan: false });
        }
    }

    function matches(entry) {
        if (kind !== 'all' && entry.type !== kind) return false;
        if (followed.checked && !entry.following) return false;
        if (!category.value) return true;
        return entry.type === 'sponsor' ? entry.categories.includes(category.value) : entry.category === category.value;
    }

    function refresh() {
        const bounds = map.getBounds();
        const groups = new Map();
        const origin = radius.value === '0' ? map.getCenter() : position(center.value);
        const visible = profiles.filter(matches).map(profile => ({
            ...profile, miles: origin.distanceTo(position(profile.city)) / 1609.344
        })).filter(profile => bounds.contains(position(profile.city)) && (radius.value === '0' || profile.miles <= Number(radius.value)))
            .sort((a, b) => a.miles - b.miles);
        markers.clearLayers();
        for (const profile of visible) {
            if (!groups.has(profile.city)) groups.set(profile.city, []);
            groups.get(profile.city).push(profile);
        }
        groups.forEach((group, city) => addMarker(city, group));
        list.replaceChildren(...visible.map(profileLink));
        page.querySelector('[data-count]').textContent = visible.length + (visible.length === 1 ? ' match' : ' matches') + ' nearby';
        page.querySelector('[data-empty]').hidden = visible.length !== 0;
        const other = unplaced.filter(matches);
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
            map.fitBounds(circle.getBounds(), { padding: [24, 24], animate: false });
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
    center.addEventListener('change', fit);
    radius.addEventListener('change', fit);
    function selectKind(value) {
        kind = value;
        buttons.forEach(item => item.setAttribute('aria-pressed', String(item.dataset.kind === kind)));
        if (kind === 'member') {
            category.value = '';
            followed.checked = false;
        }
        category.disabled = followed.disabled = kind === 'member';
        refresh();
    }
    buttons.forEach(button => button.addEventListener('click', () => selectKind(button.dataset.kind)));
    category.addEventListener('change', () => selectKind(kind === 'all' && category.value ? 'experience' : kind));
    followed.addEventListener('change', refresh);
    new ResizeObserver(() => map.invalidateSize({ pan: false })).observe(canvas);
})();
