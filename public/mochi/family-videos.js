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
    if (!response.ok) throw new Error((await response.json()).error);
    return response.json();
  }
  function filter(kind) {
    selected=kind;
    grid.hidden=kind==='lists';
    library.querySelector('.fv-lists').hidden=kind!=='lists';
    for (const button of library.querySelectorAll('[data-filter]')) {
      button.setAttribute('aria-pressed', button.dataset.filter === kind);
    }
    for (const card of grid.querySelectorAll('[data-kind]')) {
      const switches=card.querySelectorAll('.fv-info > .fv-row [data-profile]');
      const approved=Array.from(switches).some(input=>input.checked);
      card.hidden = kind==='approved' ? !approved : switches.length>0 && Array.from(switches).every(input=>input.checked);
      if (card.hidden) card.querySelector('video')?.pause();
    }
    for (const note of library.querySelectorAll('.fv-empty')) {
      note.hidden=kind!=='approved'||!!grid.querySelector('.fv-info > .fv-row [data-profile="'+note.dataset.profile+'"]:checked');
    }
  }
  library.querySelector('.fv-tabs').addEventListener('click', event => {
    const button = event.target.closest('[data-filter]');
    if (button) filter(button.dataset.filter);
  });
  library.addEventListener('change', async event => {
    if (event.target.name==='photo' && event.target.files.length) {
      event.target.closest('fieldset').querySelectorAll('input[type=radio]').forEach(radio=>radio.checked=false);
    }
    if (event.target.name==='cover') event.target.closest('fieldset').querySelector('[name=photo]').value='';

    const input = event.target;
    if (!input.matches('[role=switch][data-profile]')) return;
    const id = input.closest('[data-id]').dataset.id;
    input.disabled = true;
    try {
      await send(input.dataset.action || 'toggle', {id, profile: Number(input.dataset.profile), enabled: input.checked});
      if (input.dataset.action==='pin' || input.dataset.action==='toggle-list') await refresh();
      else {syncLists();filter(selected);}
      status.textContent = t('Guardado', 'Saved');
    } catch {
      input.checked = !input.checked;
      status.textContent = t('No se guardó. Vuelve a intentarlo.', 'Could not save. Try again.');
    } finally {
      input.disabled = false;
    }
  });
  library.addEventListener('submit', async event => {
    const form=event.target;
    if (!form.matches('[data-speech-profile]')) return;
    event.preventDefault();
    const submit=form.querySelector('button');
    submit.disabled=true;
    status.textContent='';
    try {
      await send('speech-language',{profile:Number(form.dataset.speechProfile),language:form.elements.language.value});
      await refresh();
      filter('approved');
      status.textContent=t('Guardado','Saved');
      form.reset();
    } catch (error) {
      status.textContent=problem(error);
    } finally {
      submit.disabled=false;
    }
  });
  function syncLists() {
    for (const list of library.querySelectorAll('.fv-lists [data-keys]')) {
      const keys=JSON.parse(list.dataset.keys);
      for (const input of list.querySelectorAll('[role=switch]')) {
        const enabled=keys.filter(id=>cardFor(id)?.querySelector('.fv-info > .fv-row [data-profile="'+input.dataset.profile+'"]')?.checked).length;
        input.checked=enabled===keys.length;
        input.indeterminate=enabled>0 && enabled<keys.length;
      }
    }
  }
  const upload = library.querySelector('#fv-upload');
  const form = upload.querySelector('form');
  const fileInput = form.elements.file;
  const grid = library.querySelector('.fv-grid');
  const cardFor = id => grid.querySelector('[data-id="'+id+'"]');
  syncLists();
  const pending = new Set();
  let transferring = false;
  let timer;
  const page = library.dataset.page;
  let selected = page === 'upload' ? 'pending' : (page || 'approved');
  filter(selected);
  const announce = message => { status.textContent = message; };
  const readyMessage = t('Tu video está listo', 'Your video is ready');
  const errors = {
    unavailable: t('La IA aún no está disponible. Puedes escribir la descripción y las palabras aquí.', 'AI is not available yet. You can enter the description and words here.'),
    list: t('Escribe un nombre y selecciona al menos un video.', 'Name your list and select at least one video.'),
    size: t('Este video pasa de 1 GB. Prueba con uno más corto.', 'This video is over 1 GB. Try a shorter one.'),
    quota: t('Se agotó el espacio de tu familia.', 'Your family is out of space.'),
    format: t('No pudimos abrir este archivo. Prueba con un MP4.', 'We couldn’t open this file. Try an MP4.'),
    photo: t('Elige una foto JPG, PNG o WebP de hasta 8 MB.', 'Choose a JPG, PNG or WebP photo up to 8 MB.'),
    details: t('Revisa el título y usa palabras diferentes.', 'Check the title and use different words.'),
    busy: t('Mochi está preparando tu video.', 'Mochi is getting your video ready.')
  };
  function problem(error) {
    return errors[error.message] || t('No se guardó. Vuelve a intentarlo.', 'Could not save. Try again.');
  }
  async function refresh() {
    const response = await fetch(page ? location.href : library.dataset.panel+'?lang='+library.lang,{cache:'no-store'});
    if (!response.ok) throw new Error();
    const doc = new DOMParser().parseFromString(await response.text(),'text/html');
    const next = doc.querySelector('.fv-grid');
    if (!next) throw new Error();
    grid.replaceChildren(...next.children);
    library.querySelector('.fv-lists').replaceChildren(...doc.querySelector('.fv-lists').children);
    order.replaceChildren(...doc.querySelector('.fv-order').children);
    syncLists();
    filter(selected);
  }
  async function monitor() {
    clearTimeout(timer);
    if (!pending.size) return;
    if (!library.querySelector('dialog[open],input:disabled') && !transferring) {
      try {
        for (const id of pending) {
          const video = await send('status',{id});
          if (video.status==='queued' || video.status==='processing') continue;
          await refresh();
          pending.delete(id);
          if (video.status==='ready') {
            announce(readyMessage);
            if (page || location.hash==='#family-videos') cardFor(id)?.querySelector('dialog')?.showModal();
          } else if (video.status==='failed') announce(errors.format);
          break;
        }
      } catch { announce(t('Reconectando…','Reconnecting…')); }
    }
    if (pending.size) timer=setTimeout(monitor,5000);
  }
  for (const item of grid.querySelectorAll('[data-status=processing],[data-status=queued]')) pending.add(item.dataset.id);
  monitor();
  library.addEventListener('click', async event => {
    const button = event.target.closest('button');
    if (!button) return;
    const card = button.closest('[data-id]');
    const id = card?.dataset.id;
    if (button.hasAttribute('data-close')) button.closest('dialog').close();
    if (button.hasAttribute('data-new-list') || button.hasAttribute('data-edit-list')) openList(card);
    if (button.hasAttribute('data-delete-list') && confirm(t('¿Borrar esta lista?', 'Delete this list?'))) {
      try { await send('delete-list',{id}); card.remove(); }
      catch (error) { announce(problem(error)); }
    }
    if (button.hasAttribute('data-edit')) card.querySelector('dialog').showModal();
    if (button.hasAttribute('data-suggest')) card.querySelector('.fv-consent').hidden=false;
    if (button.hasAttribute('data-cancel')) card.querySelector('.fv-consent').hidden=true;
    if (button.hasAttribute('data-consent')) {
      card.querySelector('.fv-consent').hidden=true;
      const editor=card.querySelector('form');
      const feedback=editor.querySelector('[role=status]');
      button.disabled=true;
      feedback.textContent=t('Mochi está preparando una propuesta…','Mochi is preparing a suggestion…');
      try {
        let result=await send('suggest',{id,language:library.lang,consent:true});
        while (['queued','processing'].includes(result.status) && editor.isConnected) {
          await new Promise(resolve=>setTimeout(resolve,6000));
          result=await send('suggestion',{id});
        }
        if (!editor.isConnected) return;
        if (result.status!=='ready') throw new Error('unavailable');
        editor.elements.description.value=result.suggestion.description;
        editor.querySelectorAll('[name="words[]"]').forEach((field,i)=>{field.value=result.suggestion.words[i];});
        feedback.textContent=t('Revisa la propuesta antes de guardarla.','Review the suggestion before saving.');
      } catch (error) { feedback.textContent=problem(error); }
      finally { button.disabled=false; }
    }
    if (button.hasAttribute('data-upload') || button.hasAttribute('data-resume')) {
      if (transferring) return;
      form.reset();
      form.dataset.resume=id || '';
      const recording=button.dataset.upload==='record';
      fileInput.accept=recording?'video/*':'.mp4,.mov,.webm,.mp3,.m4a';
      if (recording) fileInput.setAttribute('capture','user');
      else fileInput.removeAttribute('capture');
      form.elements.permission.closest('label').hidden=!!id;
      form.elements.permission.required=!id;
      upload.showModal();
      if (recording) fileInput.click();
    }
    if (button.hasAttribute('data-delete') && !transferring && confirm(t('¿Borrar este video para siempre?', 'Delete this video forever?'))) {
      button.disabled=true;
      try {
        await send('delete',{id});
        pending.delete(id);
        await refresh();
        announce(t('Video borrado','Video deleted'));
      } catch (error) { announce(problem(error)); button.disabled=false; }
    }
  });
  async function transfer(id,file,offset) {
    let failures=0;
    while (offset<file.size) {
      const chunk=file.slice(offset,offset+2097152);
      try {
        const response=await fetch(endpoint('chunk')+'&id='+id+'&offset='+offset,{method:'POST',headers,body:chunk});
        if (!response.ok) throw new Error();
        const result=await response.json();
        if (result.uploaded<=offset || result.uploaded>file.size) throw new Error();
        offset=result.uploaded;
        failures=0;
        const progress=cardFor(id)?.querySelector('progress');
        if (progress) progress.value=offset;
        announce(t('Subiendo… Puedes seguir en otra cosa.', 'Uploading… You can do something else.')+' '+Math.floor(offset*100/file.size)+'%');
      } catch (error) {
        if (++failures>4) throw error;
        await new Promise(resolve=>setTimeout(resolve,1000*failures));
        const current=await send('status',{id}).catch(()=>null);
        if (current) offset=current.uploaded;
      }
    }
  }
  form.addEventListener('submit',async event=>{
    event.preventDefault();
    if (transferring) return;
    const file=fileInput.files[0];
    if (!file) return;
    if (file.size>Number(library.dataset.max)) { if (page!=='upload') upload.close(); announce(errors.size); return; }
    transferring=true;
    upload.close();
    let id=form.dataset.resume;
    try {
      if (!id) {
        const result=await send('begin',{name:file.name,bytes:file.size,permission:form.elements.permission.checked});
        id=result.id;
      }
      const current=await send('status',{id});
      if (current.bytes!==file.size) throw new Error('format');
      filter('pending');
      await refresh();
      await transfer(id,file,current.uploaded);
      pending.add(id);
      if (page==='upload') {
        library.dataset.page='pending';
        form.reset();
      }
      announce(errors.busy);
      await refresh();
    } catch (error) {
      announce(problem(error));
    } finally {
      transferring=false;
      monitor();
    }
  });
  library.addEventListener('submit',async event=>{
    const editor=event.target;
    if (!editor.closest('.fv-edit')) return;
    event.preventDefault();
    const button=editor.querySelector('button[type=submit],button:not([type])');
    button.disabled=true;
    try {
      const response=await fetch(endpoint('save'),{method:'POST',headers,body:new FormData(editor)});
      if (!response.ok) throw new Error((await response.json()).error);
      editor.closest('dialog').close();
      await refresh();
      announce(t('Guardado','Saved'));
    } catch (error) {
      editor.querySelector('[role=status]').textContent=problem(error);
    } finally { button.disabled=false; }
  });
  const listEditor=library.querySelector('#fv-list-editor');
  const order=listEditor.querySelector('.fv-order');
  let dragged;
  function arrange(row) {
    const checked=row.querySelector('input').checked;
    row.draggable=checked;
    if (checked) order.insertBefore(row,order.querySelector('.fv-order-row:not(:has(:checked))'));
    else order.append(row);
  }
  function openList(card) {
    const form=listEditor.querySelector('form');
    form.reset();
    form.dataset.id=card?.dataset.id||'0';
    form.elements.title.value=card?.querySelector('h3').textContent||'';
    form.querySelector('[role=status]').textContent='';
    for (const row of order.children) row.draggable=false;
    for (const key of JSON.parse(card?.dataset.keys||'[]')) {
      const row=order.querySelector('[data-key="'+key+'"]');
      if (!row) continue;
      row.querySelector('input').checked=true;
      arrange(row);
    }
    listEditor.showModal();
  }
  order.addEventListener('change',event=>arrange(event.target.closest('.fv-order-row')));
  order.addEventListener('dragstart',event=>{
    dragged=event.target.closest('.fv-order-row');
    event.dataTransfer.setData('text/plain','video');
  });
  order.addEventListener('dragend',()=>{dragged=null;});
  order.addEventListener('dragover',event=>{
    const row=event.target.closest('.fv-order-row');
    if (!dragged || !row?.draggable || row===dragged) return;
    event.preventDefault();
    const bounds=row.getBoundingClientRect();
    if (event.clientY<bounds.top+bounds.height/2) row.before(dragged);
    else row.after(dragged);
  });
  order.addEventListener('drop',event=>event.preventDefault());
  order.addEventListener('click',event=>{
    const move=event.target.closest('[data-move]');
    if (!move) return;
    const row=move.closest('.fv-order-row');
    const other=move.dataset.move==='-1'?row.previousElementSibling:row.nextElementSibling;
    if (!other?.draggable) return;
    if (move.dataset.move==='-1') other.before(row);
    else other.after(row);
    move.focus();
  });
  listEditor.querySelector('form').addEventListener('submit',async event=>{
    event.preventDefault();
    const form=event.target;
    const button=form.querySelector('[type=submit]');
    button.disabled=true;
    try {
      const items=Array.from(order.querySelectorAll('input:checked'),input=>input.value);
      await send('save-list',{id:form.dataset.id,title:form.elements.title.value,items});
      listEditor.close();
      await refresh();
      filter('lists');
      announce(t('Guardado','Saved'));
    } catch (error) {
      form.querySelector('[role=status]').textContent=problem(error);
    } finally { button.disabled=false; }
  });
})();
