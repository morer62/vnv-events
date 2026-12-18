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
    const portfolio = form.elements.portfolio_url;
    const video = form.elements.video_url;
    const driving = form.elements.driving_confirmed;
    const roleNote = form.querySelector('[data-work-role-note]');
    const roleDescription = form.querySelector('[data-work-role-description]');
    const roleRequirements = form.querySelector('[data-work-role-requirements]');
    const bartenderFields = form.querySelector('[data-work-bartender]');
    const bartenderCapacity = form.elements.bartender_guest_capacity;
    const bartenderAge = form.elements.bartender_age_confirmed;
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

    function validateVideo() {
        video.setCustomValidity(video.required && video.value && video.value === portfolio.value
            ? 'Use a separate link for the performance video.' : '');
    }

    function updateRole() {
        const choice = role.selectedOptions[0];
        const { description = '', requirements = '', sample = '' } = choice?.dataset ?? {};
        roleNote.hidden = !description && !requirements;
        roleDescription.textContent = description;
        roleRequirements.hidden = !requirements;
        roleRequirements.textContent = requirements;

        const isBartender = role.value === 'bartender';
        bartenderFields.hidden = !isBartender;
        for (const field of [bartenderCapacity, bartenderAge]) {
            field.disabled = !isBartender;
            field.required = isBartender;
        }
        portfolio.required = sample === 'portfolio' || sample === 'both';
        video.required = sample === 'both';
        validateVideo();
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

    const selected = role.selectedOptions[0];
    if (selected?.dataset.department) department.value = selected.dataset.department;
    updateDepartment();
    updateTrack();

    department.addEventListener('change', updateDepartment);
    role.addEventListener('change', updateRole);
    portfolio.addEventListener('input', validateVideo);
    video.addEventListener('input', validateVideo);
    form.addEventListener('change', event => { if (event.target.name === 'track') updateTrack(); });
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
