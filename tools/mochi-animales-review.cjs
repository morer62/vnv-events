// Standalone offline player + printable sheet, no external assets or network requests.
const {timeline,root}=require('./mochi-animales.cjs');
const {renderer}=require('./mochi-animales-stage.cjs');
const fs=require('node:fs');
const {createCanvas}=require('../artifacts/mochi/studio/node_modules/@napi-rs/canvas');
const parts=timeline(), animals=parts.filter(p=>p.kind==='animal');
const page=root+'/Mochi-Animales';
const sheet=createCanvas(2500,1590),c=sheet.getContext('2d');
c.scale(2,2);c.fillStyle='#fffcf1';c.fillRect(0,0,1250,795);c.font='bold 13px Arial';c.textAlign='center';
for(const [i,p] of animals.entries()){
  const x=i%10*125,y=Math.floor(i/10)*159;
  c.save();c.translate(x,y+3);c.scale(.415,.415);
  renderer(p.a.id)(c,p.a.id,1.7);c.restore();
  c.fillStyle='#103742';c.fillText(p.a.word,x+62.5,y+145);
}
fs.writeFileSync(page+'-lamina.png',sheet.toBuffer('image/png'));
const clock=s=>String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0');
const groups=parts.filter(p=>p.kind==='chapter').map(p=>'<details '+(p.g===0?'open':'')+'><summary>'+p.group.title+'</summary>'+
  animals.filter(a=>a.g===p.g).map(a=>'<button type="button" data-seek="'+a.start+'"><span>'+clock(a.start)+'</span>'+a.a.word+'</button>').join('')+
  '<button type="button" data-seek="'+(p.start+280)+'"><span>'+clock(p.start+280)+'</span>Juego de repaso</button></details>').join('');
const html='<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>50 animales con Mochi</title>'+
'<style>body{margin:0;background:#fffaee;font:17px/1.5 system-ui;color:#173d51}main{max-width:1100px;margin:auto;padding:24px}h1{font:700 clamp(30px,5vw,48px) "Arial Rounded MT Bold",system-ui;margin:0 0 24px}small{color:#127567;font-weight:700}section{display:grid;grid-template-columns:2fr 1fr;gap:20px}video{width:100%;aspect-ratio:16/9;border-radius:18px;background:#fff6dd}article{align-self:start;position:sticky;top:16px}a,summary{color:#126358;font-weight:700}nav{display:flex;flex-wrap:wrap;gap:15px;margin:16px 0}details{border-radius:18px;padding:0 16px;background:white;margin:0 0 10px}summary{cursor:pointer;padding:14px 0}button{display:block;width:100%;cursor:pointer;border:0;border-top:1px solid #dbebdd;background:white;color:inherit;font:inherit;text-align:left;padding:10px 0}button span{font-size:14px;color:#126358;margin-right:16px}button:hover,button:focus-visible{background:#ebf7ed}p{margin:0}img{width:100%;border-radius:16px;margin-top:20px}@media(max-width:760px){main{padding:14px}section{display:block}article{position:static}}</style>'+
'<main><small>MOCHI · ESPAÑOL · 25 MINUTOS</small><h1>50 animales con Mochi</h1><section><article><video playsinline controls preload="metadata" aria-label="50 animales con Mochi" poster="Mochi-Animales-miniatura.png" src="Mochi-Animales.mp4"></video>'+
'<nav><a href="Mochi-Animales.mp4">Video</a><a href="Mochi-Animales.srt">Subtítulos</a><a href="Mochi-Animales-registro.csv">Palabras y frases</a><a href="Mochi-Animales-lamina.png">Lámina</a></nav>'+
'<p>Elige un animal para escuchar su nombre. Después, intenta decirlo sin mirar la palabra.</p></article><aside>'+groups+'</aside></section><img alt="Los 50 animales y sus nombres" src="Mochi-Animales-lamina.png"></main>'+
'<script>const v=document.querySelector("video");document.querySelectorAll("button[data-seek]").forEach(b=>b.onclick=()=>{v.currentTime=Number(b.dataset.seek);v.play().catch(()=>{});v.scrollIntoView({block:"nearest"})})</script></html>';
fs.writeFileSync(page+'.html',html);
