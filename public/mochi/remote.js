(() => {
  'use strict';
  const direction={ArrowLeft:[-1,0],ArrowRight:[1,0],ArrowUp:[0,-1],ArrowDown:[0,1]};
  function setup(player,stage) {
    let usingRemote=false;
    const controls=()=>{
      const dialog=player.querySelector('dialog[open]');
      const scope=dialog||stage.querySelector('.pond-levels:not([hidden])')||player;
      return Array.from(scope.querySelectorAll('button:not(:disabled),[role="button"],[role="slider"],canvas[tabindex],summary'))
        .filter(el=>el.getClientRects().length && !el.closest('[hidden]') && el.id!=='lock' && el.id!=='home');
    };
    function focus(el) {
      if (!el) return;
      el.focus({preventScroll:true});
      el.scrollIntoView({block:'nearest',inline:'nearest'});
    }
    function back() {
      const dialog=player.querySelector('dialog[open]');
      if(dialog) {
        if(dialog.id==='parent-check') dialog.close();
        return;
      }
      const menu=stage.querySelector('.pond-levels:not([hidden])');
      if (menu) stage.querySelector('.pond-level').click();
      else if (!document.getElementById('home').hidden) document.getElementById('home').click();
    }
    function navigate(event) {
      const key=event.key;
      if (['Backspace','Escape','GoBack','BrowserBack','Back'].includes(key) && event.target.tagName!=='INPUT') {
        event.preventDefault();
        back();
        return;
      }
      if (event.defaultPrevented || event.target.tagName==='INPUT' || event.target.matches?.('[role=slider]')) return;
      if (!direction[key] && !['Enter','OK',' '].includes(key)) return;
      usingRemote=true;
      player.classList.add('remote-active');
      const items=controls();
      const current=document.activeElement;
      if (!items.includes(current) || current.classList.contains('child-name')) {
        event.preventDefault();
        focus(items.find(item=>item.classList.contains('tile'))||items[0]);
        return;
      }
      if (!direction[key]) {
        if (key==='OK' || event.isTrusted===false) {
          event.preventDefault();
          current.click();
        }
        return;
      }
      event.preventDefault();
      const [dx,dy]=direction[key];
      const center=el=>{
        const box=el.getBoundingClientRect();
        return [box.left+box.width/2,box.top+box.height/2];
      };
      const [x,y]=center(current);
      let nearest=null,minimum=Infinity;
      for(const item of items) {
        if(item===current) continue;
        const [px,py]=center(item);
        const distance=(px-x)*dx+(py-y)*dy;
        if(distance<=5) continue;
        const offset=Math.abs((px-x)*dy-(py-y)*dx);
        const score=distance+3*offset;
        if(score<minimum) {nearest=item;minimum=score;}
      }
      focus(nearest);
    }
    const observer=new MutationObserver(()=>{
      if(!usingRemote || document.activeElement?.closest('dialog') || stage.contains(document.activeElement)) return;
      const items=controls();
      const first=stage.querySelector('.adventure canvas')||items.find(item=>item.classList.contains('tile'))||items[0];
      focus(first);
    });
    observer.observe(stage,{childList:true,subtree:true});
    document.addEventListener('pointerdown',()=>{
      usingRemote=false;
      player.classList.remove('remote-active');
    });
    document.addEventListener('keydown',navigate);
    window.addEventListener('mochi-back',back);
    const keys=['ArrowUp','ArrowDown','ArrowLeft','ArrowRight','Enter','Escape'];
    let held=new Set(),frame=0;
    function gamepad() {
      const pad=navigator.getGamepads?.().find(Boolean);
      const next=new Set();
      if(pad) {
        const map=[12,13,14,15,0,1];
        map.forEach((i,j)=>{if(pad.buttons[i]?.pressed) next.add(keys[j]);});
        if(Math.abs(pad.axes[0])>.55) next.add(pad.axes[0]>0?'ArrowRight':'ArrowLeft');
        if(Math.abs(pad.axes[1])>.55) next.add(pad.axes[1]>0?'ArrowDown':'ArrowUp');
      }
      const emit=(key,type)=>document.activeElement.dispatchEvent(new KeyboardEvent(type,{key,bubbles:true,cancelable:true}));
      for(const key of held) if(!next.has(key)) emit(key,'keyup');
      for(const key of next) if(!held.has(key)) emit(key,'keydown');
      held=next;
      frame=requestAnimationFrame(gamepad);
    }
    window.addEventListener('gamepadconnected',()=>{if(!frame)gamepad();});
    if(navigator.getGamepads?.().some(Boolean)) gamepad();
  }
  window.MochiRemote={setup};
})();
