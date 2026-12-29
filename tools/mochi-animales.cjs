// A single Spanish episode, separate from the seven-day snack unit.
const assert=require('node:assert/strict');
const fs=require('node:fs');
const {createHash}=require('node:crypto');
const {execFile}=require('node:child_process');
const run=require('node:util').promisify(execFile);
const {root}=require('./mochi-voice.cjs');
const voice='es-VE-PaolaNeural', rate='-10%', pitch='+1Hz';
const folder=root+'/studio/paola';
const file=s=>folder+'/'+createHash('sha256').update([voice,rate,pitch,s].join('|')).digest('hex').slice(0,24)+'.mp3';
const intro=[[.3,'¡Hola! Soy Mochi. ¿Jugamos?'],[5.9,'Hoy conoceremos cincuenta animales.'],[9.9,'Primero escucha. Después, repite conmigo.'],[15.7,'También puedes señalar. ¡Vamos!']];
const closing=[[.5,'¡Qué viaje tan bonito!'],[4,'¿Cuál fue tu animal favorito?'],[10,'Dime su nombre y haz un gesto.'],[16,'¡Hasta pronto, amigos!']];
const turns=['Ahora tú.','Dilo conmigo.','Te escucho.','¡Tu turno!','¿Lo repetimos?'];
const prompts=['¿Cómo se llama?','¿Recuerdas su nombre?','¿Qué animal ves?','¿Cómo se dice?','¿Quién es?'];
const openings=['¡Mira quién está en casa!','Vamos a visitar la granja.','Conozcamos a los animales salvajes.','Mira con cuidado en la naturaleza.','¡Vamos a explorar el mar!'];
const cues=['Escucha y repite','Repite conmigo','Tu turno','En una frase','Otra frase','¿Cómo se llama?','¡Ahí está!'];
function timeline(){
  const {groups}=require('../content/mochi/animales-01.json');
  assert.equal(groups.length,5);
  const names=new Set(), ids=new Set(), parts=[];
  let elapsed=0;
  const add=(kind,duration,lines,data={})=>{
    parts.push({kind,duration,start:elapsed,lines:lines.map(([at,text])=>({at,text})),...data});
    elapsed+=duration;
  };
  add('intro',20,intro);
  for (const [g,group] of groups.entries()){
    assert.equal(group.animals.length,10);
    add('chapter',10,[[.5,openings[g]],[5.5,'¡Vamos a descubrirlos!']],{g,group});
    for(const [i,a] of group.animals.entries()){
      assert(!ids.has(a.id) && !names.has(a.word));
      ids.add(a.id); names.add(a.word);
      for(const s of [a.phrase,a.second])assert(s.toLowerCase().includes(a.word),a.id);
      const name=a.word[0].toUpperCase()+a.word.slice(1)+'.';
      const num=g*10+i+1;
      add('animal',27,[[.5,name],[3.6,name],[6.6,turns[(i+g)%5]],[10.5,a.phrase],
        [15,a.second],[19.6,prompts[(i+g*2)%5]],[24.3,name]],{g,i,num,a,group});
    }
    const pair=[group.animals[2],group.animals[7]];
    if(g%2)pair.reverse();
    const target=pair[g%2];
    const article=target.phrase.split(' ')[0].toLowerCase();
    const question='¿Dónde está '+article+' '+target.word+'?';
    add('review',12,[[.5,question],[6,'¡Aquí está!'],[9.15,article[0].toUpperCase()+article.slice(1)+' '+target.word+'.']],{g,group,pair,target,question});
  }
  add('end',20,closing);
  assert.equal(ids.size,50);assert.equal(elapsed,1500);
  return parts;
}
async function generate(strings) {
  fs.mkdirSync(folder,{recursive:true});
  const queue=Array.from(new Set(strings));
  console.log('Paola:',queue.length,'lines');
  const worker=async()=>{
    while(queue.length){
      const s=queue.shift(),dest=file(s);
      if(fs.existsSync(dest)&&fs.statSync(dest).size>1500)continue;
      const tmp=dest+'.tmp';
      await run('python',['-m','edge_tts','--voice',voice,'--rate='+rate,'--pitch='+pitch,'--text',s,'--write-media',tmp],{timeout:25000});
      if(fs.statSync(tmp).size<1500)throw Error('Incomplete line: '+s);
      fs.renameSync(tmp,dest);
    }
  };
  await Promise.all([worker(),worker(),worker()]);
  console.log('Voices ready.');
}
if(require.main===module){
  const mode=process.argv[2];
  const common=[...intro,...closing].map(x=>x[1]).concat(turns,prompts,openings,'¡Vamos a descubrirlos!','¡Muy bien!');
  if(mode==='common'||mode==='voice')generate(mode==='common'?common:timeline().flatMap(p=>p.lines.map(l=>l.text))).catch(e=>{console.error(e.message);process.exitCode=1});
  else console.log(timeline().map(p=>[p.start,p.kind,p.a?.word||p.group?.title||'']));
}
module.exports={timeline,file,root,cues,voice};
