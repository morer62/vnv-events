(() => {
  'use strict';
  const colors = [
    ['#f34d4e','Rojo','Red'], ['#ff963f','Naranja','Orange'],
    ['#ffd339','Amarillo','Yellow'], ['#4fbd72','Verde','Green'],
    ['#398dec','Azul','Blue'], ['#9364de','Morado','Purple'],
    ['#fc8bb7','Rosa','Pink'], ['#9c6342','Marrón','Brown'],
    ['#292e38','Negro','Black'], ['#ffffff','Blanco','White']
  ];
  const size = 480;
  const surface = (width = size) => {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = width;
    return canvas.getContext('2d', {willReadFrequently:width !== size});
  };
  function palette(ui, select) {
    const box = ui.node('div','palette');
    colors.forEach(([color,es,en],index) => {
      const swatch = ui.button('', () => select(index));
      swatch.style.backgroundColor = color;
      swatch.setAttribute('aria-label',ui.t(es,en));
      swatch.setAttribute('aria-pressed','false');
      box.append(swatch);
    });
    return box;
  }

  // Each region owns its ink. The outline is redrawn last, even while the pen is down.
  function board(canvas, options) {
    const {parts = [], decorate, changed, tool, started, completed} = options;
    const ctx = canvas.getContext('2d');
    const scale=options.scale||1;
    canvas.width = canvas.height = size*scale;
    ctx.scale(scale,scale);
    const layers = (parts.length ? parts : [{}]).map(() => {
      const layer=surface(size*scale);
      layer.scale(scale,scale);
      return layer;
    });
    const strokes = options.strokes || [];
    const filled = new Set();
    let pointer = null, stroke, moved, active = -1;
    const masks = parts.map(({path},index) => {
      const mask = surface(96);
      mask.scale(.2,.2);
      mask.fill(path);
      mask.globalCompositeOperation='destination-out';
      for (const other of parts.slice(index+1)) mask.fill(other.path);
      return mask.getImageData(0,0,96,96).data;
    });
    function render() {
      ctx.clearRect(0,0,size,size);
      if (!options.transparent) {
        ctx.fillStyle = '#fff';
        ctx.fillRect(0,0,size,size);
      }
      if (options.guide) {
        ctx.save();
        ctx.globalAlpha = .23;
        ctx.strokeStyle = '#526670';
        ctx.setLineDash([5,9]);
        ctx.lineWidth = 4;
        for (const part of options.guide) ctx.stroke(part.path);
        ctx.restore();
      }
      ctx.lineWidth = 7;
      ctx.lineJoin = ctx.lineCap = 'round';
      ctx.strokeStyle = '#1b3a4b';
      for (const [index,layer] of layers.entries()) {
        const path = parts[index]?.path;
        if (path) {
          ctx.fillStyle = '#fff';
          ctx.fill(path);
        }
        ctx.drawImage(layer.canvas,0,0,size,size);
        if (path) ctx.stroke(path);
      }
      decorate?.(ctx);
      if (active >= 0 && parts[active]) {
        ctx.save();
        ctx.setLineDash([5,13]);
        ctx.strokeStyle = '#ffb42e';
        ctx.lineWidth = 5;
        ctx.stroke(parts[active].path);
        ctx.restore();
      }
    }
    function apply(mark, from = 0) {
      const [part,color,width,magic,points] = mark;
      const layer = layers[part];
      if (!layer) return;
      const path = parts[part]?.path;
      layer.save();
      if (path && width) layer.clip(path);
      const ink = colors[color]?.[0] || '#fff';
      layer.fillStyle = layer.strokeStyle = ink;
      if (!width && path) {
        layer.fill(path);
        filled.add(part);
      } else {
        if (color === -1) layer.globalCompositeOperation = 'destination-out';
        layer.lineWidth = width;
        layer.lineJoin = layer.lineCap = 'round';
        layer.beginPath();
        layer.moveTo(points[from],points[from+1]);
        if (points.length === 2) layer.lineTo(points[0]+.01,points[1]);
        for (let i=from+2; i<points.length; i+=2) {
          if (magic === 2) {
            layer.strokeStyle = colors[(i/2)%7][0];
            layer.beginPath();
            layer.moveTo(points[i-2],points[i-1]);
          }
          layer.lineTo(points[i],points[i+1]);
          if (magic === 2) layer.stroke();
        }
        if (magic !== 2 || points.length === 2) layer.stroke();
        if (magic && magic !== 2) {
          layer.fillStyle = magic === 1 ? '#fff' : '#ffdc4a';
          for (let i=from; i<points.length; i+=2) {
            if (i%6) continue;
            const x=points[i], y=points[i+1], r=magic===1?5:10;
            layer.beginPath();
            for (let j=0;j<10;j++) {
              const angle=j*Math.PI/5-Math.PI/2, rad=j%2?r*.42:r;
              layer.lineTo(x+Math.cos(angle)*rad,y+Math.sin(angle)*rad);
            }
            layer.fill();
          }
        }
      }
      layer.restore();
    }
    function replay() {
      filled.clear();
      for (const layer of layers) layer.clearRect(0,0,size,size);
      for (const mark of strokes) apply(mark);
      render();
    }
    function cover(index) {
      const sample = surface(96);
      sample.drawImage(layers[index].canvas,0,0,96,96);
      const pixels = sample.getImageData(0,0,96,96).data;
      let total=0, count=0;
      for (let i=3; i<pixels.length; i+=4) {
        if (masks[index][i]<128) continue;
        total++;
        if (pixels[i]>=128) count++;
      }
      return total && count/total>=.85;
    }
    function fill(index, color) {
      if (!parts[index] || color<0) return;
      const mark = [index,color,0,0,[]];
      strokes.push(mark);
      apply(mark);
      active=-1;
      render();
      completed?.(index);
      changed?.();
    }
    function point(event) {
      const rect = canvas.getBoundingClientRect();
      const scale = size/rect.width;
      return [event.clientX-rect.left,event.clientY-rect.top].map(raw =>
        Math.max(0,Math.min(size,Math.round(raw*scale))));
    }
    function down(event) {
      if (!tool || pointer!==null || !event.isPrimary || event.button!==0 || options.locked ||
        (event.pointerType==='touch' && Math.max(event.width,event.height)>46)) return;
      const [x,y] = point(event);
      let index=0;
      if (parts.length) {
        index=parts.findLastIndex(part=>ctx.isPointInPath(part.path,x,y));
        if (index<0) return;
      }
      pointer=event.pointerId;
      canvas.setPointerCapture(pointer);
      const {color, width, magic} = tool();
      stroke=[index,color,width,magic,[x,y]];
      strokes.push(stroke);
      moved=false;
      active=-1;
      started?.(index);
      apply(stroke);
      render();
    }
    function move(event) {
      if (pointer===null || event.pointerId!==pointer) return;
      const points=stroke[4], start=points.length-2;
      const events=event.getCoalescedEvents?.() || [];
      for (const sample of events.length ? events : [event]) {
        const [x,y]=point(sample);
        if (Math.hypot(x-points.at(-2),y-points.at(-1))<2) continue;
        if (Math.hypot(x-points[0],y-points[1])>7) moved=true;
        points.push(x,y);
      }
      if (points.length>start+2) {
        apply(stroke,start);
        render();
      }
    }
    function end(event) {
      if (pointer===null || (event && event.pointerId!==pointer)) return;
      if (event?.type==='pointerup') move(event);
      const [index,color]=stroke;
      pointer=null;
      if (parts.length && color>=0 && ((!moved && event?.type==='pointerup') || (!filled.has(index) && cover(index)))) {
        stroke[2]=stroke[3]=0;
        stroke[4]=[];
        apply(stroke);
        render();
        completed?.(index);
      }
      changed?.();
    }
    canvas.onpointerdown=down;
    canvas.onpointermove=move;
    canvas.onpointerup=canvas.onpointercancel=canvas.onlostpointercapture=end;
    replay();
    return {
      strokes, render, fill, end,
      animate() { options.locked=true; options.transparent=true; active=-1; render(); },
      get painting() { return pointer!==null; },
      highlight(index) { active=index; render(); },
      guide(parts) { options.guide=parts; render(); },
      undo() {
        if (pointer!==null || !strokes.length) return;
        strokes.pop();
        replay();
        changed?.();
      }
    };
  }

  window.MochiInk={colors,palette,board,size};
})();
