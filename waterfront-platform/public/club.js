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
