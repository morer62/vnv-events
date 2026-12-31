(() => {
  'use strict';
  const page = document.body;
  const status = document.getElementById('space-status');
  let timer, saving = Promise.resolve();
  function show(message) {
    clearTimeout(timer);
    status.textContent = message;
    timer = setTimeout(() => { status.textContent = ''; }, 2700);
  }
  if (sessionStorage.getItem('mochi-saved')===location.href) {
    sessionStorage.removeItem('mochi-saved');
    show(page.dataset.saved);
  }
  if (status.textContent) show(status.textContent);
  document.querySelectorAll('[data-icon]').forEach(node => {
    node.innerHTML = window.MochiIcons[node.dataset.icon] || '';
  });
  window.addEventListener('pagehide', () => { document.documentElement.hidden = true; });
  window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });

  function save(form, values = new FormData(form)) {
    if (!form.reportValidity()) return;
    for (const choice of form.querySelectorAll('[data-field][aria-pressed=true]')) {
      values.set(choice.dataset.field, choice.dataset.value);
    }
    for (const control of form.querySelectorAll('[data-field][role=switch]')) {
      values.set(control.dataset.field, control.getAttribute('aria-checked') === 'true' ? '1' : '0');
    }
    saving = saving.then(async () => {
      const response = await fetch(form.getAttribute('action'), {
        method: 'POST', body: values, headers: {'X-Mochi-Save': '1'}, cache: 'no-store',
      });
      const result = await response.json();
      if (!response.ok || !result.ok) {
        show(result.message || page.dataset.failed);
        return;
      }
      if (form.elements.child_password && values.get('child_password')===form.elements.child_password.value) form.elements.child_password.value = '';
      if (form.hasAttribute('data-refresh')) {
        sessionStorage.setItem('mochi-saved',location.href);
        location.reload();
        return;
      }
      show(page.dataset.saved);
    }).catch(() => show(page.dataset.failed));
  }
  document.querySelectorAll('form[data-save]').forEach(form => {
    form.querySelectorAll('[data-ready]').forEach(field=>{field.disabled=false;});
    form.addEventListener('submit', event => { event.preventDefault(); save(form); });
    form.addEventListener('change', event => { if (event.target.name) save(form); });
    form.addEventListener('click', event => {
      const button = event.target.closest('button[data-field]');
      if (!button) return;
      if (button.getAttribute('role') === 'switch') {
        const on = button.getAttribute('aria-checked') !== 'true';
        button.setAttribute('aria-checked',String(on));
        if (button.dataset.field === 'plan[enabled]') form.querySelector('[data-limits]').hidden = !on;
      } else {
        for (const choice of form.querySelectorAll('button[data-field]')) {
          if (choice.dataset.field === button.dataset.field) choice.setAttribute('aria-pressed',String(choice === button));
        }
      }
      save(form);
    });
  });
  document.querySelectorAll('[data-confirm]').forEach(button => {
    button.addEventListener('click',event => {
      event.preventDefault();
      document.getElementById(button.dataset.confirm).showModal();
    });
  });
  document.querySelectorAll('[data-cancel]').forEach(button => {
    button.addEventListener('click',() => button.closest('dialog').close());
  });
  const levels = document.getElementById('levels');
  if (levels) {
    const boxes = [...levels.querySelectorAll('input[type=checkbox]')];
    const all = document.getElementById('all-games');
    const selectAll = all.textContent;
    function update() {
      const count = boxes.filter(box => box.checked).length;
      document.getElementById('count').textContent = count;
      levels.querySelector('.pie').hidden = count === 0;
      all.textContent = count === boxes.length ? all.dataset.clear : selectAll;
    }
    levels.addEventListener('change',update);
    all.addEventListener('click',() => {
      const mark = boxes.some(box => !box.checked);
      boxes.forEach(box => { box.checked = mark; });
      update();
    });
    update();
  }
  const plan = document.querySelector('.create [data-time-plan]');
  document.querySelectorAll('.time-plan input[name=volume]').forEach(input=>{
    input.addEventListener('input',()=>{input.closest('label').querySelector('output').textContent=input.value;});
  });
  if (plan) {
    plan.addEventListener('change',event => {
      const field = event.target;
      if (field.name === 'plan[enabled]') plan.querySelector('[data-limits]').hidden = !field.checked;
      if (field.dataset.module) plan.querySelector('[data-weekend="'+field.dataset.module+'"]').value = field.value;
      if (field.name === 'volume') field.closest('label').querySelector('output').textContent = field.value;
    });
  }
  const song = document.querySelector('[data-song]');
  if (song) {
    let stop;
    song.addEventListener('click',async () => {
      if (stop) {
        stop();
        stop = null;
        song.textContent = song.dataset.play;
        return;
      }
      const audio = new AudioContext();
      audio.resume();
      try {
        const response = await fetch(song.dataset.song,{cache:'no-store'});
        if (!response.ok) throw new Error();
        const mix = await response.json();
        stop = window.MochiDJ.replay(audio,mix,location.pathname.replace(/panel\/mochi$/, ''),()=>{
          stop = null;
          song.textContent = song.dataset.play;
        });
        song.dataset.play = song.textContent;
        song.textContent = document.documentElement.lang === 'en' ? 'Stop' : 'Detener';
      } catch {
        audio.close();
        show(page.dataset.failed);
      }
    });
    window.addEventListener('pagehide',()=>stop?.());
  }
})();
