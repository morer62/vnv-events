(() => {
  'use strict';
  for (const group of document.querySelectorAll('.game-levels')) {
    const dialog = group.querySelector('dialog');
    let form;
    group.addEventListener('click',event=>{
      const button=event.target.closest('[data-level-confirm]');
      if (!button) return;
      form=button.form;
      dialog.querySelector('p').textContent=button.dataset.levelConfirm;
      dialog.showModal();
      dialog.querySelector('[data-cancel]').focus();
    });
    dialog.querySelector('[data-cancel]').onclick=()=>dialog.close();
    dialog.querySelector('[data-confirm]').onclick=()=>{
      dialog.close();
      const action=document.createElement('input');
      action.type='hidden';
      action.name='action';
      action.value='reset-level';
      form.append(action);
      form.requestSubmit();
    };
  }
})();
