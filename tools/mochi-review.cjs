// Builds a portable, non-networked review sheet in the local media folder.
const {bank,timeline}=require('./mochi-week.cjs');
const {root}=require('./mochi-voice.cjs');
const fs=require('node:fs');
const {execFileSync}=require('node:child_process');
const assert=require('node:assert/strict');
const safe=x=>String(x).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;');
const base=n=>'Mochi-ES-01-0'+n;
const items=['dia;tema;clave;español;inglés;frase;combinación;práctica'];
const review=bank.days.map(({day,title,task,words})=>{
  const id=base(day);
  const scenes=timeline(day).slice(1,-1);
  for(const w of words)items.push([day,title,w.id,w.es,w.en,w.phrase,w.combo,task].join(';'));
  const links=words.map(w=>{
    const start=scenes.find(p=>p.w.id===w.id).start;
    const time=new Date(start*1000).toISOString().slice(14,19);
    return '<tr><td><a href="#dia'+day+'" data-start="'+start+'">'+time+'</a></td><th scope="row">'+safe(w.es)+'</th><td>'+safe(w.combo)+'</td></tr>';
  }).join('');
  return '<article id="dia'+day+'"><div><video controls playsinline preload="none" poster="'+id+'-miniatura.png" src="'+id+'.mp4" aria-label="'+safe(title)+'"></video><div class="links"><a href="'+id+'.mp4">MP4</a><a href="'+id+'.srt">Subtítulos</a><a href="'+id+'-registro.csv">50 turnos</a><a href="'+id+'-miniatura.png">Miniatura</a></div></div><div><small>Día '+day+' · 15 min</small><h2>'+safe(title)+'</h2><p>'+safe(task)+'</p><table>'+links+'</table></div></article>';
}).join('');
const html='<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mochi · Semana 1</title><style>'+
'body{margin:0;background:#fff9ed;color:#183c4e;font:17px/1.5 system-ui,sans-serif}main{max-width:1100px;margin:auto;padding:24px}h1,h2{font-family:"Arial Rounded MT Bold",system-ui;margin:0}h1{font-size:clamp(32px,5vw,56px)}h2{font-size:28px}a,small{color:#096456;font-weight:700}nav,.links{display:flex;gap:12px;flex-wrap:wrap}nav a{background:#146b5d;color:white;padding:10px 20px;border-radius:24px;text-decoration:none}article{background:white;padding:24px;border-radius:24px;display:grid;grid-template-columns:1fr 1fr;gap:28px;margin:24px 0;box-shadow:0 8px 22px #6636000b}video{width:100%;border-radius:20px;aspect-ratio:16/9;background:#fff8e2}.links{padding-top:16px;font-size:15px}table{width:100%;font-size:15px;text-align:left;border-collapse:collapse}td,th{padding:7px 5px;border-top:1px solid #ebe5d8}td a{display:inline-block;min-height:32px}small{letter-spacing:1px}img{width:88px;float:right;border-radius:50%}@media(max-width:840px){article{grid-template-columns:1fr;padding:14px}main{padding:14px}}'+
'</style><main><img alt="Mochi" src="Mochi-perfil.png"><small>MOCHI · SEMANA 1</small><h1>De la merienda al picnic</h1><p>50 palabras, siete capítulos, una práctica en familia por día. Elige una hora para saltar a la primera aparición de cada palabra. <a href="Palabras-semana-01.csv">Registro completo</a>.</p><nav>'+bank.days.map(d=>'<a href="#dia'+d.day+'">Día '+d.day+'</a>').join('')+'</nav>'+review+'</main><script>document.querySelectorAll("[data-start]").forEach(a=>a.addEventListener("click",()=>{const v=a.closest("article").querySelector("video");v.currentTime=+a.dataset.start;v.play().catch(()=>{});}));document.querySelectorAll("video").forEach(v=>v.addEventListener("play",()=>document.querySelectorAll("video").forEach(o=>{if(o!==v)o.pause()})));</script></html>';
fs.writeFileSync(root+'/Semana-01.html',html);
fs.writeFileSync(root+'/Palabras-semana-01.csv','\uFEFF'+items.join('\r\n'));
if(process.argv[2]==='--verify') {
  for(const {day} of bank.days){
    const id=root+'/'+base(day);
    const f=id+'.mp4';
    const {streams,format}=JSON.parse(execFileSync('ffprobe',['-v','error','-show_streams','-show_format','-of','json',f]));
    assert.equal(+format.duration,900);
    const v=streams.find(s=>s.codec_type==='video'),a=streams.find(s=>s.codec_type==='audio');
    assert.equal(+a.duration,900);assert.equal(+v.duration,900);assert.equal(+v.nb_frames,10800);
    assert.equal(v.width,1280);assert.equal(v.height,720);
    assert.equal(fs.readFileSync(id+'-registro.csv','utf8').split('\r\n').length,51);
    assert.equal(fs.readFileSync(id+'.srt','utf8').split('-->').length-1,208);
    execFileSync('ffmpeg',['-v','error','-xerror','-i',f,'-f','null','-']);
    console.log('Day',day,'OK: 900 s, 10800 frames, 208 cues, 50 turns, decoded.');
  }
}
