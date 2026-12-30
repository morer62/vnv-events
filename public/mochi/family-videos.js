(() => {
  'use strict';
  const library = document.querySelector('#family-videos');
  if (!library) return;
  const t = (es, en) => library.lang === 'en' ? en : es;
  const status = library.querySelector('.fv-status');
  const endpoint = action => library.dataset.panel + '?family_video=' + action;
  const headers = {'X-Mochi-Csrf': library.dataset.csrf};
  async function send(action, data) {
    const response = await fetch(endpoint(action), {
      method: 'POST', headers, body: JSON.stringify(data), cache: 'no-store'
    });
    if (!response.ok) throw new Error();
    return response.json();
  }
  function filter(kind) {
    for (const button of library.querySelectorAll('[data-filter]')) {
      button.setAttribute('aria-pressed', button.dataset.filter === kind);
    }
    for (const card of library.querySelectorAll('[data-kind]')) {
      card.hidden = kind !== 'all' && card.dataset.kind !== kind;
    }
  }
  library.querySelector('.fv-tabs').addEventListener('click', event => {
    const button = event.target.closest('[data-filter]');
    if (button) filter(button.dataset.filter);
  });
  library.addEventListener('change', async event => {
    const input = event.target;
    if (!input.matches('[role=switch][data-profile]')) return;
    const id = input.closest('[data-id]').dataset.id;
    input.disabled = true;
    try {
      await send('toggle', {id, profile: Number(input.dataset.profile), enabled: input.checked});
      status.textContent = t('Guardado', 'Saved');
    } catch {
      input.checked = !input.checked;
      status.textContent = t('No se guardó. Vuelve a intentarlo.', 'Could not save. Try again.');
    } finally {
      input.disabled = false;
    }
  });
})();
