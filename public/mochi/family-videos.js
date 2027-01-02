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
  const upload = library.querySelector('#fv-upload');
  const form = upload.querySelector('form');
  const fileInput = form.elements.file;
  const grid = library.querySelector('.fv-grid');
  const cardFor = id => grid.querySelector('[data-id="'+id+'"]');
  const listPanel=library.querySelector('.fv-lists');
  const preview=library.querySelector('#fv-preview');
  const youtube=library.querySelector('#fv-youtube');
  const filters=library.querySelector('.fv-filters');
  const undo=library.querySelector('[data-undo]');
  const bulk=library.querySelector('[data-add-all]');
  const art = key => new URL('../mochi/art/'+key+'.webp', new URL(library.dataset.panel,location.href)).href;
  let lists=JSON.parse(listPanel.dataset.lists);
  let selected=Number(listPanel.dataset.current)||Number(Object.keys(lists)[0]);
  let lastChange=null, saving=false;
  const pending = new Set();
  let transferring = false;
  let timer;
  const page = library.dataset.page;
  const topics = [
    t('Animales','Animals'),t('Comida y cocina','Food and cooking'),t('Música','Music'),
    t('Mi día','My day'),t('Mi familia','My family'),t('Otros','Other')
  ];
  const normalize=value=>value.toLowerCase().normalize('NFD').replace(/\p{M}/gu,'');
  function prepareCards(){
    const themes=new Set();
    for (const card of grid.children) {
      const {kind,id}=card.dataset;
      const info=card.querySelector('.fv-info');
      const heading=info.querySelector('h3');
      const episode=Number(id.split('-')[2]);
      const theme=kind==='family'?topics[4]:kind==='youtube'?topics[5]:episode<=2?topics[0]:episode<=6?topics[1]:episode===8?topics[2]:topics[3];
      card.dataset.theme=theme;
      themes.add(theme);
      card.dataset.videoTitle=normalize(heading.textContent);
      if (!card.querySelector('video') && kind!=='youtube') continue;
      const cover=card.querySelector('.fv-cover');
      const image=cover.querySelector('img');
      const open=document.createElement('button');
      open.type='button';
      open.dataset.preview='';
      open.setAttribute('aria-label',t('Ver ','Preview ')+heading.textContent);
      open.append(image);
      cover.prepend(open);
      if (kind==='youtube'||card.dataset.status==='saved'||kind==='mochi') {
        const add=document.createElement('button');
        add.type='button';
        add.className='button alt';
        add.dataset.add='';
        heading.after(add);
      }
    }
    const field=filters.querySelector('[data-theme]');
    const before=field.value;
    field.replaceChildren(field.options[0],...Array.from(themes,theme=>new Option(theme,theme)));
    if (themes.has(before)) field.value=before;
  }
  function filter(){
    const current=lists[selected];
    const members=new Set(current?.items);
    const assigned=new Set(Object.values(lists).flatMap(list=>list.items));
    const search=normalize(filters.querySelector('[data-search]').value.trim());
    const origin=filters.querySelector('[data-origin]').value;
    const language=filters.querySelector('[data-lang]').value;
    const theme=filters.querySelector('[data-theme]').value;
    const unassigned=filters.querySelector('[data-unassigned]').checked;
    let count=0, missing=0;
    for (const card of grid.children) {
      const data=card.dataset;
      const add=card.querySelector('[data-add]');
      const active=members.has(data.id);
      card.hidden=!data.videoTitle.includes(search)||!!(origin&&origin!==data.kind)||
        !!(language&&data.lang!==language&&data.lang!=='both')||!!(theme&&theme!==data.theme)||
        (unassigned&&assigned.has(data.id));
      if (!card.hidden) count++;
      if (add) {
        add.disabled=!current||saving;
        add.textContent=active?t('✓ Quitar','✓ Remove'):t('+ Agregar','+ Add');
        add.setAttribute('aria-pressed',String(active));
        if (!active&&!card.hidden) missing++;
      }
      const badge=card.querySelector('.fv-new');
      if (badge) badge.hidden=assigned.has(data.id);
      if (data.kind==='youtube') {
        const image=card.querySelector('img');
        const src=art(current?.mascot||'rana');
        if (image.src!==src) image.src=src;
      }
    }
    library.querySelector('[data-results]').textContent=count+' '+t('videos','videos');
    bulk.disabled=!missing||!current||saving;
    undo.hidden=!lastChange;
    undo.disabled=saving;
  }
  function showLists(){
    const menu=listPanel.querySelector('.fv-collections');
    menu.replaceChildren();
    for (const list of Object.values(lists).sort((a,b)=>Number(b.id===Number(listPanel.dataset.current))-Number(a.id===Number(listPanel.dataset.current)))) {
      const pick=document.createElement('button');
      pick.type='button';
      pick.dataset.collection=list.id;
      pick.dataset.color=list.color;
      pick.setAttribute('aria-pressed',String(list.id===selected));
      const mascot=document.createElement('img');
      mascot.src=art(list.mascot);
      mascot.alt='';
      const title=document.createElement('strong');
      title.textContent=list.title;
      const count=document.createElement('span');
      count.textContent=list.items.length+' '+t('videos','videos');
      pick.append(mascot,title);
      if (list.viewer) {
        const viewer=document.createElement('span');
        viewer.textContent=list.viewer;
        pick.append(viewer);
      }
      pick.append(count);
      menu.append(pick);
    }
    listPanel.querySelector('[data-selected-title]').textContent=lists[selected]?.title||'';
    listPanel.querySelector('[data-edit-list]').hidden=!lists[selected];
    for(const select of library.querySelectorAll('select[name=list]')){
      select.replaceChildren(new Option(t('Solo en la biblioteca','Library only'),'0'),
        ...Object.values(lists).map(list=>new Option(list.title,String(list.id))));
      select.value=String(selected||0);
    }
    filter();
  }
  function selections(card){
    const options=preview.querySelector('[data-preview-lists]');
    options.replaceChildren();
    for(const list of Object.values(lists)){
      const label=document.createElement('label');
      label.className='fv-check';
      const checkbox=document.createElement('input');
      checkbox.type='checkbox';
      checkbox.checked=list.items.includes(card.dataset.id);
      checkbox.disabled=saving;
      checkbox.onchange=()=>change(list.id,[card.dataset.id],checkbox.checked);
      label.append(checkbox,list.title);
      options.append(label);
    }
  }
  function openPreview(card){
    preview.querySelector('h3').textContent=card.querySelector('h3').textContent;
    preview.dataset.id=card.dataset.id;
    preview.querySelector('[role=status]').textContent='';
    let media=card.querySelector('video')?.cloneNode();
    if (!media) {
      media=document.createElement('iframe');
      media.src='https://www.youtube-nocookie.com/embed/'+card.dataset.youtubeId+'?rel=0&playsinline=1';
      media.title=preview.querySelector('h3').textContent;
      media.sandbox='allow-scripts allow-same-origin allow-presentation';
      media.referrerPolicy='strict-origin-when-cross-origin';
    }
    preview.querySelector('[data-preview-media]').replaceChildren(media);
    selections(card);
    preview.showModal();
  }
  preview.addEventListener('close',()=>preview.querySelector('[data-preview-media]').replaceChildren());
  async function change(id,keys,add,restore=null){
    if (saving || !lists[id]) return;
    const list=lists[id];
    const before=list.items;
    const items=restore|| (add?[...new Set([...before,...keys])]:before.filter(key=>!keys.includes(key)));
    saving=true;
    filter();
    try {
      await send('save-list',{...list,items});
      list.items=items;
      lastChange=restore?null:{id,items:before};
      announce(t('Guardado','Saved'));
      if (preview.open) preview.querySelector('[role=status]').textContent=t('Guardado','Saved');
    } catch(error) {
      announce(problem(error));
      if (preview.open) preview.querySelector('[role=status]').textContent=problem(error);
    } finally {
      saving=false;
      showLists();
      if (preview.open) selections(cardFor(preview.dataset.id));
    }
  }
  filters.addEventListener('input',filter);
  bulk.onclick=()=>change(selected,Array.from(grid.querySelectorAll('.fv-item:not([hidden]):has([data-add])'),card=>card.dataset.id),true);
  undo.onclick=()=>change(lastChange.id,[],false,lastChange.items);
  library.addEventListener('change',event=>{
    if (event.target.name==='photo' && event.target.files.length) {
      event.target.closest('fieldset').querySelectorAll('input[type=radio]').forEach(radio=>radio.checked=false);
    }
    if (event.target.name==='cover') event.target.closest('fieldset').querySelector('[name=photo]').value='';
  });
  prepareCards();
  showLists();
  const announce = message => { status.textContent = message; };
  const readyMessage = t('Tu video está listo', 'Your video is ready');
  const errors = {
    unavailable: t('La IA aún no está disponible. Puedes escribir la descripción y las palabras aquí.', 'AI is not available yet. You can enter the description and words here.'),
    list: t('Revisa la colección y vuelve a intentarlo.', 'Review the collection and try again.'),
    youtube:t('Revisa el enlace de YouTube y el título.','Check the YouTube link and title.'),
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
    lists=JSON.parse(doc.querySelector('.fv-lists').dataset.lists);
    if (!lists[selected]) selected=Number(listPanel.dataset.current)||Number(Object.keys(lists)[0]);
    order.replaceChildren(...doc.querySelector('.fv-order').children);
    prepareCards();
    showLists();
  }
  async function monitor() {
    clearTimeout(timer);
    if (!pending.size) return;
    if (!library.querySelector('dialog[open]') && !transferring && !saving) {
      try {
        for (const id of pending) {
          const video = await send('status',{id});
          if (video.status==='queued' || video.status==='processing') continue;
          await refresh();
          pending.delete(id);
          if (video.status==='saved') announce(readyMessage);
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
    if (button.dataset.collection) {
      selected=Number(button.dataset.collection);
      showLists();
    }
    if (button.hasAttribute('data-preview')) openPreview(card);
    if (button.hasAttribute('data-add')) change(selected,[id],!lists[selected].items.includes(id));
    if (button.hasAttribute('data-youtube')) {
      youtube.querySelector('form').reset();
      youtube.querySelector('select[name=list]').value=String(selected||0);
      youtube.showModal();
    }
    if (button.hasAttribute('data-new-list') || button.hasAttribute('data-edit-list')) {
      openList(button.hasAttribute('data-new-list')?null:lists[selected]);
    }
    if (button.hasAttribute('data-delete-list') && confirm(t('¿Borrar la colección? Los videos seguirán en tu biblioteca.', 'Delete this collection? Videos stay in your library.'))) {
      try {
        await send('delete-list',{id:selected});
        lastChange=null;
        listEditor.close();
        await refresh();
        announce(t('Colección borrada','Collection deleted'));
      } catch (error) { announce(problem(error)); }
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
      fileInput.multiple=!recording&&!id;
      form.elements.list.value=String(selected||0);
      form.elements.list.closest('label').hidden=!!id;
      form.elements.language.closest('label').hidden=!!id;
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
    const files=Array.from(fileInput.files);
    if (!files.length) return;
    if (files.some(file=>file.size>Number(library.dataset.max))) {announce(errors.size);return;}
    transferring=true;
    upload.close();
    let completed=0;
    try {
      for (const file of files) {
        let id=form.dataset.resume;
        if (!id) {
          const result=await send('begin',{name:file.name,bytes:file.size,permission:form.elements.permission.checked,
            language:form.elements.language.value,list:Number(form.elements.list.value)});
          id=result.id;
        }
        const current=await send('status',{id});
        if (current.bytes!==file.size) throw new Error('format');
        await transfer(id,file,current.uploaded);
        pending.add(id);
        completed++;
      }
      announce(t('Subidos','Uploaded')+' '+completed+' / '+files.length);
    } catch (error) {
      announce(problem(error));
    } finally {
      transferring=false;
      await refresh().catch(()=>announce(problem({})));
      monitor();
    }
  });
  youtube.querySelector('form').addEventListener('submit',async event=>{
    event.preventDefault();
    const editor=event.target;
    const submit=editor.querySelector('.button');
    submit.disabled=true;
    try {
      await send('youtube',Object.fromEntries(new FormData(editor)));
      youtube.close();
      await refresh();
      announce(t('Guardado','Saved'));
    } catch(error) {editor.querySelector('[role=status]').textContent=problem(error);}
    finally {submit.disabled=false;}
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
  function openList(list) {
    const form=listEditor.querySelector('form');
    form.reset();
    form.dataset.id=list?.id||'0';
    form.elements.title.value=list?.title||'';
    form.querySelector('[role=status]').textContent='';
    const used=new Set(Object.values(lists).map(row=>row.mascot));
    const available=Array.from(form.querySelectorAll('[name=mascot]')).find(input=>!used.has(input.value));
    form.elements.mascot.value=list?.mascot||available?.value||'rana';
    form.elements.color.value=list?.color||'mint';
    form.querySelector('[data-delete-list]').hidden=!list||!!list.default_profile;
    for (const input of form.querySelectorAll('[name=viewer]')) {
      input.checked=list?list.profiles.includes(Number(input.value)):Number(input.value)===Number(listPanel.dataset.current);
      input.disabled=Number(input.value)===list?.default_profile;
    }
    for (const row of order.children) row.draggable=false;
    for (const key of list?.items||[]) {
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
      const profiles=Array.from(form.querySelectorAll('[name=viewer]:checked'),input=>Number(input.value));
      const result=await send('save-list',{id:form.dataset.id,title:form.elements.title.value,items,profiles,
        mascot:form.elements.mascot.value,color:form.elements.color.value});
      selected=result.id;
      lastChange=null;
      listEditor.close();
      await refresh();
      announce(t('Guardado','Saved'));
    } catch (error) {
      form.querySelector('[role=status]').textContent=problem(error);
    } finally { button.disabled=false; }
  });
})();
