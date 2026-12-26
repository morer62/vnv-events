(() => {
    function button(text, fn) {
        const control = document.createElement('button');
        control.type = 'button';
        control.textContent = text;
        control.addEventListener('click', fn);
        return control;
    }

    function chip(text, remove) {
        const item = document.createElement('span');
        item.className = 'wf-selected-chip';
        item.textContent = text;
        const clear = button('×', remove);
        clear.setAttribute('aria-label', 'Remove ' + text);
        item.append(clear);
        return item;
    }

    for (const social of document.querySelectorAll('[data-wf-social]')) initSocial(social);

    const picker = document.querySelector('[data-wf-interests]');
    if (!picker) return;
    const form = picker.closest('form');
    const limit = Number(picker.dataset.limit);
    const list = picker.querySelector('[data-wf-interest-list]');
    const field = picker.querySelector('#wf-interest-input');
    const entry = picker.querySelector('[data-wf-interest-entry]');
    const suggestions = picker.querySelector('[data-wf-suggestions]');
    const counter = picker.querySelector('[data-wf-interest-count]');
    const topics = [
        'Waterfront brunch', 'Pilates', 'Sailing', 'Cooking classes', 'Pickleball', 'Spa days',
        'Sunset cruises', 'Yacht outings', 'Boat picnics', 'Beach walks', 'Beach yoga', 'Paddleboarding',
        'Kayaking', 'Snorkeling', 'Swimming', 'Surfing', 'Dolphin watching', 'Sunrise walks',
        'Waterfront dining', 'Beach picnics', 'Coastal photography', 'Fishing', 'Sailing lessons',
        'Eco tours', 'Mangrove tours', 'Island day trips', 'Poolside afternoons', 'Seashell collecting',
        'Yoga', 'Hot yoga', 'Reformer Pilates', 'Barre', 'Meditation', 'Breathwork', 'Sound baths',
        'Massage', 'Facials', 'Skincare', 'Beauty workshops', 'Makeup lessons', 'Hair styling',
        'Wellness retreats', 'Nutrition', 'Journaling', 'Mindfulness', 'Aromatherapy', 'Stretching',
        'Tennis', 'Padel', 'Golf', 'Running', 'Walking groups', 'Cycling', 'Hiking', 'Outdoor fitness',
        'Dance fitness', 'Strength training', 'Boxing', 'Zumba', 'Roller skating', 'Horseback riding',
        'Brunch', 'Coffee tastings', 'Tea parties', 'Afternoon tea', 'Baking', 'Cake decorating',
        'Pastry workshops', 'Chocolate tastings', 'Wine tastings', 'Mixology', 'Mocktails',
        'Farmers markets', 'Food festivals', 'Chef’s tables', 'Private dinners', 'Sushi making',
        'Pasta making', 'Healthy cooking', 'Vegan cuisine', 'Seafood', 'Food tours', 'Picnics',
        'Art galleries', 'Museums', 'Painting', 'Watercolor', 'Ceramics', 'Pottery', 'Jewelry making',
        'Floral design', 'Candle making', 'Sewing', 'Crochet', 'Knitting', 'Calligraphy', 'Drawing',
        'Photography', 'Film photography', 'Craft workshops', 'Interior design', 'Gardening',
        'Botanical gardens', 'Fashion', 'Personal styling', 'Shopping', 'Vintage markets',
        'Book clubs', 'Creative writing', 'Poetry', 'Podcasts', 'Live music', 'Jazz', 'Concerts',
        'Theater', 'Ballet', 'Comedy shows', 'Outdoor movies', 'Film festivals', 'Karaoke',
        'Salsa dancing', 'Bachata', 'Ballroom dancing', 'Live DJs', 'Gala dinners', 'Rooftop dinners',
        'Networking', 'Entrepreneurship', 'Women in business', 'Career development', 'Mentoring',
        'Local volunteering', 'Charity events', 'Community service', 'Beach cleanups', 'Fundraising',
        'Board games', 'Trivia nights', 'Escape rooms', 'Family photography', 'Science museums',
        'Aquariums', 'Zoos', 'Nature trails', 'Parks', 'Kids’ cooking classes', 'Family crafts',
        'Parenting workshops', 'Story time', 'Pet-friendly outings', 'Travel', 'Weekend getaways',
    ];
    const aliases = {
        'Yoga': 'yoga', 'Spa days': 'masajes relajacion', 'Cooking classes': 'cocina cocinar',
        'Waterfront brunch': 'desayuno brunch', 'Sailing': 'velero navegar', 'Sunset cruises': 'atardecer',
        'Beach walks': 'playa caminar', 'Wine tastings': 'vino', 'Painting': 'pintura', 'Dance fitness': 'baile',
        'Photography': 'fotografia', 'Gardening': 'jardin', 'Running': 'correr', 'Live music': 'musica',
        'Book clubs': 'libros lectura', 'Floral design': 'flores', 'Travel': 'viajes',
    };
    const normalize = value => value.trim().replace(/\s+/g, ' ').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
    const chosen = new Map([...list.children].map(item => [normalize(item.textContent), item.textContent]));
    const catalog = topics.map(label => ({label, key:normalize(label), aliases:aliases[label] || ''}));

    function suggest() {
        const term = normalize(field.value);
        const options = catalog.filter(item => !chosen.has(item.key));
        const matches = term
            ? [...options.filter(item => item.key.startsWith(term)),
                ...options.filter(item => !item.key.startsWith(term) && (item.key.includes(term) || item.aliases.includes(term)))]
            : options;
        suggestions.replaceChildren(...matches.slice(0, 6).map(({label}) => button(label, () => addInterest(label))));
    }

    function renderInterests() {
        list.replaceChildren();
        for (const [key,label] of chosen) {
            const item = chip(label, () => {
                chosen.delete(key);
                renderInterests();
                field.focus();
            });
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'application_interests[]';
            input.value = label;
            item.append(input);
            list.append(item);
        }
        const full = chosen.size >= limit;
        counter.textContent = chosen.size + ' / ' + limit;
        entry.hidden = suggestions.hidden = full;
        field.disabled = full;
        if (!full) suggest();
    }

    function addInterest(value) {
        const label = value.trim().replace(/\s+/g, ' ');
        if (!label) return true;
        const key = normalize(label);
        const valid = /^[\p{L}\p{M}\p{N} .,&+'’/#()–-]+$/u.test(label) && /\p{L}/u.test(label);
        const message = !valid ? 'Enter an interest name with letters.' : chosen.has(key) ? 'You already added this interest.' : '';
        field.setCustomValidity(message);
        if (message) { field.reportValidity(); return false; }
        if (chosen.size >= limit) return false;
        chosen.set(key, catalog.find(item => item.key === key)?.label || label);
        field.value = '';
        renderInterests();
        if (!field.disabled) field.focus();
        return true;
    }

    field.addEventListener('input', () => { field.setCustomValidity(''); suggest(); });
    picker.querySelector('[data-wf-add-interest]').addEventListener('click', () => addInterest(field.value));
    renderInterests();

    field.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || event.isComposing) return;
        event.preventDefault();
        addInterest(field.value);
    });
    form.addEventListener('submit', event => {
        if (!addInterest(field.value)) event.preventDefault();
    });
    function initSocial(social) {
        const form = social.closest('form');
        const socialEntry = social.querySelector('[data-wf-social-entry]');
        const socialInput = social.querySelector('#wf-social-input');
        const supportedNetworks = social.querySelector('#wf-social-networks strong').textContent;
        const socialList = social.querySelector('[data-wf-social-list]');
        const feedback = social.querySelector('[data-wf-social-feedback]');
        const fields = [...social.querySelectorAll('[data-hosts]')];
        const network = input => input.closest('label').textContent.trim();
        social.querySelector('[data-wf-social-fields]').hidden = true;
        socialEntry.hidden = false;
        function renderLinks() {
            socialList.replaceChildren();
            for (const input of fields.filter(item => item.value)) {
                const item = chip(network(input), () => {
                    input.value = '';
                    feedback.textContent = '';
                    renderLinks();
                    socialInput.focus();
                });
                item.title = input.value;
                socialList.append(item);
            }
        }
        function addLink() {
            const raw = socialInput.value.trim();
            if (!raw) return true;
            let url;
            try { url = new URL(raw.includes('://') ? raw : 'https://' + raw); } catch { /* Show the inline validation message. */ }
            const input = fields.find(item => item.dataset.hosts.split(',').includes(url?.hostname));
            const valid = input && url.protocol === 'https:' && !url.username && !url.password && !url.port
                && url.pathname.replaceAll('/', '') && url.href.length <= 300;
            if (!valid) {
                socialInput.setCustomValidity('Use an HTTPS profile link from ' + supportedNetworks + '.');
                socialInput.reportValidity();
                return false;
            }
            const replacing = !!input.value;
            input.value = url.href;
            feedback.textContent = network(input) + (replacing ? ' link updated.' : ' link added.');
            socialInput.value = '';
            renderLinks();
            return true;
        }
        socialInput.addEventListener('input', () => socialInput.setCustomValidity(''));
        social.querySelector('[data-wf-add-social]').addEventListener('click', addLink);
        renderLinks();

        socialInput.addEventListener('keydown', event => {
            if (event.key !== 'Enter' || event.isComposing) return;
            event.preventDefault();
            addLink();
        });
        form.addEventListener('submit', event => {
            if (!addLink()) event.preventDefault();
        });
    }
})();
