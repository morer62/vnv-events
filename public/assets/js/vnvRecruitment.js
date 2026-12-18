(() => {
    const form = document.querySelector('[data-work-application]');
    if (!form) return;

    const steps = [...form.querySelectorAll('[data-work-step]')];
    const progress = [...form.querySelectorAll('.vnv-work-progress li')];
    const next = form.querySelector('[data-work-next]');
    const back = form.querySelector('[data-work-back]');
    const send = form.querySelector('[type="submit"]');
    const department = form.querySelector('#work-department');
    const role = form.elements.role_key;
    const additionalPicker = form.querySelector('#work-additional-role');
    const additionalList = form.querySelector('[data-work-additional-roles]');
    const roleOptions = new Map([...role.options].filter(option => option.value).map(option => [option.value, option]));
    const additionalRoles = new Set(JSON.parse(additionalList.dataset.selectedRoles).filter(key => roleOptions.has(key)));
    const portfolio = form.elements.portfolio_url;
    const video = form.elements.video_url;
    const resume = form.elements.resume;
    const driving = form.elements.driving_confirmed;
    const roleNote = form.querySelector('[data-work-role-note]');
    const roleDescription = form.querySelector('[data-work-role-description]');
    const roleRequirements = form.querySelector('[data-work-role-requirements]');
    const bartenderFields = form.querySelector('[data-work-bartender]');
    const bartenderCapacity = form.elements.bartender_guest_capacity;
    const bartenderAge = form.elements.bartender_age_confirmed;
    const payMin = form.elements.expected_hourly_min;
    const payMax = form.elements.expected_hourly_max;
    let position = 0;

    function showStep(index, focus = true) {
        position = index;
        steps.forEach((step, i) => { step.hidden = i !== position; });
        progress.forEach((step, i) => {
            if (i === position) step.setAttribute('aria-current', 'step');
            else step.removeAttribute('aria-current');
        });
        next.hidden = index === steps.length - 1;
        send.hidden = !next.hidden;
        back.hidden = index === 0;
        if (focus) {
            const legend = steps[index].querySelector('legend');
            legend.tabIndex = -1;
            legend.focus();
        }
    }

    function updateTrack() {
        driving.required = form.elements.track.value === 'freelance';
        driving.closest('label').hidden = !driving.required;
    }

    function toggleSample(field, active) {
        field.closest('label').hidden = !active;
        field.disabled = !active;
        field.required = active;
    }

    function renderAdditionalRoles() {
        for (const option of additionalPicker.options) {
            option.disabled = option.value !== '' && (option.value === role.value || additionalRoles.has(option.value));
        }
        const items = [...additionalRoles].map(key => {
            const item = document.createElement('li');
            const label = document.createElement('span');
            label.textContent = roleOptions.get(key).textContent.trim();
            const value = document.createElement('input');
            value.type = 'hidden';
            value.name = 'additional_roles[]';
            value.value = key;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = 'Remove';
            remove.setAttribute('aria-label', 'Remove ' + label.textContent);
            remove.addEventListener('click', () => {
                additionalRoles.delete(key);
                updateRole();
                additionalPicker.focus();
            });
            item.append(label, remove, value);
            return item;
        });
        additionalList.replaceChildren(...items);
    }

    function updateRole() {
        additionalRoles.delete(role.value);
        renderAdditionalRoles();
        const choice = role.selectedOptions[0];
        const description = choice?.dataset.description ?? '';
        const selected = [role.value, ...additionalRoles].filter(key => roleOptions.has(key));
        const details = selected.map(key => roleOptions.get(key).dataset);
        const requirements = [...new Set(details.map(option => option.requirements).filter(Boolean))].join(' ');
        roleNote.hidden = !description && !requirements;
        roleDescription.hidden = !description;
        roleDescription.textContent = description;
        roleRequirements.hidden = !requirements;
        roleRequirements.textContent = requirements;

        const isBartender = selected.includes('bartender');
        bartenderFields.hidden = !isBartender;
        for (const field of [bartenderCapacity, bartenderAge]) {
            field.disabled = !isBartender;
            field.required = isBartender;
        }
        toggleSample(portfolio, details.some(option => option.sample === 'portfolio'));
        toggleSample(video, details.some(option => option.sample === 'video'));
    }

    function updateDepartment() {
        for (const option of role.options) {
            if (!option.value) continue;
            option.hidden = option.dataset.department !== department.value;
            option.disabled = option.hidden;
        }
        if (role.selectedOptions[0]?.disabled) role.value = '';
        updateRole();
    }

    function updateAvailability(day) {
        const available = day.querySelector('input[type="radio"]:checked')?.value === 'available';
        const hours = day.querySelector('[data-work-day-hours]');
        const [start, end] = hours.querySelectorAll('input[type="time"]');
        hours.hidden = !available;
        for (const input of [start, end]) {
            input.disabled = !available;
            input.required = available;
        }
        const hasHours = available && start.value !== '' && end.value !== '';
        end.setCustomValidity(hasHours && start.value === end.value ? 'Choose a different end time.' : '');
        hours.querySelector('[data-work-next-day]').hidden = !hasHours || end.value >= start.value;
    }

    const selected = role.selectedOptions[0];
    if (selected?.dataset.department) department.value = selected.dataset.department;
    updateDepartment();
    updateTrack();

    department.addEventListener('change', updateDepartment);
    role.addEventListener('change', updateRole);
    additionalPicker.addEventListener('change', () => {
        const key = additionalPicker.value;
        if (!roleOptions.has(key) || key === role.value) return;
        additionalRoles.add(key);
        additionalPicker.value = '';
        updateRole();
    });
    resume.addEventListener('change', () => {
        const file = resume.files[0];
        const valid = !file || (/\.(pdf|docx)$/i.test(file.name) && file.size <= Number(resume.dataset.maxBytes));
        resume.setCustomValidity(valid ? '' : 'Choose a PDF or DOCX résumé up to 2 MB.');
    });
    form.addEventListener('change', event => { if (event.target.name === 'track') updateTrack(); });
    const validatePayRange = () => {
        const reversed = payMin.valueAsNumber > payMax.valueAsNumber;
        payMax.setCustomValidity(reversed ? 'The maximum hourly amount must be at least the minimum.' : '');
    };
    payMin.addEventListener('input', validatePayRange);
    payMax.addEventListener('input', validatePayRange);
    validatePayRange();
    form.querySelectorAll('[data-work-day]').forEach(day => {
        updateAvailability(day);
        day.addEventListener('input', () => updateAvailability(day));
    });
    document.querySelectorAll('[data-work-department]').forEach(link => {
        link.addEventListener('click', () => {
            department.value = link.dataset.workDepartment;
            updateDepartment();
            showStep(0, false);
        });
    });

    function goNext() {
        const invalid = steps[position].querySelector(':invalid:not(fieldset)');
        if (invalid) invalid.reportValidity();
        else if (position + 1 < steps.length) showStep(position + 1);
    }

    next.addEventListener('click', goNext);
    back.addEventListener('click', () => showStep(position - 1));
    form.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.tagName === 'INPUT' && position < steps.length - 1) {
            event.preventDefault();
            goNext();
        }
    });
    form.addEventListener('invalid', event => {
        const index = steps.indexOf(event.target.closest('[data-work-step]'));
        if (index >= 0 && position > index) showStep(index, false);
    }, true);
    form.addEventListener('submit', event => {
        if (position === steps.length - 1) return;
        event.preventDefault();
        event.stopPropagation();
        goNext();
    });
    showStep(0, false);
})();
