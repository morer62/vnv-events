// Master timeline for the family dashboard's Spanish weekly bank. No profile data.
const bank = require('../content/mochi/week-01.json');
const assert = require('node:assert/strict');
const normalize = s => s.toLocaleLowerCase('es').replace(/[^\p{L} ]/gu, '');
const keys = new Set(), words = new Set();
assert.equal(bank.days.length,7);
for (const [i,d] of bank.days.entries()) {
  assert.equal(d.day,i+1);
  assert.equal(d.words.length,i?7:8);
  for (const w of d.words) {
    assert.match(w.id,/^[a-z]+$/);
    assert(!keys.has(w.id) && !words.has(w.es));
    keys.add(w.id); words.add(w.es);
    for (const s of [w.phrase,w.combo]) assert((' '+normalize(s)+' ').includes(' '+w.es+' '),w.id);
  }
}
assert.equal(words.size,50);
const prompts = [
  'Escucha y repite', 'En una frase', 'Dos palabras juntas',
  '¿Qué ves?', 'Tu turno', 'Completa la frase', 'Una más'
];
const previous = [
  [], ['cup','plate','apple','water','banana','table'],
  ['water','apple','bread','milk','red','cup'], ['want','drink','bread','milk','water','banana'],
  ['cup','please','water','plate','want','milk'], ['apple','bread','want','plate','cup','more'],
  ['fruit','water','please','bread','cheese','big']
];
const starter = ['apple','cup','water','want','big','spoon','basket'];
function timeline(day) {
  const d=bank.days[day-1], known=bank.days.slice(0,day).flatMap(x=>x.words);
  const word=id=>known.find(w=>w.id===id);
  const parts=[];
  const add=(length,mode,w,lines,phrase='')=>{
    assert(w);
    const start=parts.reduce((a,v)=>a+v.length,0);
    parts.push({start,length,mode,w,phrase,lines:lines.map(([at,text])=>({at,text}))});
  };
  add(25,-1,word(starter[day-1]),[
    [0.5,'¡Hola! Soy Mochi. ¿Nos acompañas?'],
    [6,'Hoy jugamos con las palabras. '+d.title+'.'],
    [12,'Primero, escucha. Después, dilo conmigo.'],
    [19,'También puedes señalar. ¡Vamos!']
  ]);
  for(let r=0;r<6;r++) {
    let targets=[...d.words];
    if(day>1) targets.splice([0,3,5,2,6,4][r],0,word(previous[day-1][r]));
    if(r%2) targets.reverse();
    if(r===2 || r===5) targets.push(...targets.splice(0,3));
    for (const w of targets) {
      const name=w.es[0].toUpperCase()+w.es.slice(1)+'.';
      let lines,phrase=w.phrase;
      if(r===0) lines=[[0.5,name],[4,'Otra vez. '+name],[8,'Ahora tú.'],[12.5,w.phrase]];
      if(r===1) lines=[[0.5,w.phrase],[5.5,'Dilo conmigo.'],[8.5,w.phrase],[13,name]];
      if(r===2) {
        phrase=w.combo;
        lines=[[0.5,w.combo],[5,'Tu turno.'],[10,w.combo],[14.5,name]];
      }
      if(r===3) {
        lines=[[0.5,'¿Qué ves aquí?'],[5.5,name],[9,'Ahora tú.'],[13,w.phrase]];
      }
      if(r===4) {
        phrase=w.combo;
        lines=[[0.5,name],[4,w.combo],[9,'¿Lo dices conmigo?'],[12.5,w.combo]];
      }
      if(r===5) {
        const before=w.combo.slice(0,w.combo.toLowerCase().indexOf(w.es)).trim();
        if(before.length>2) {
          phrase=w.combo;
          lines=[[0.5,'Completa la frase.'],[4,before+'…'],[9,name],[12.5,w.combo]];
        } else {
          lines=[[0.5,'¿Cómo se dice?'],[5.5,name],[9,'Muy bien.'],[12.5,w.phrase]];
        }
      }
      add(17,r,w,lines,phrase);
    }
  }
  for(const id of [starter[day-1], d.words.at(-1).id]) {
    const w=word(id);
    add(17,6,w,[[0.5,'¿Te acuerdas?'],[5,nameOf(w)],[9,'Dilo conmigo.'],[12.5,w.combo]],w.combo);
  }
  add(25,7,word(starter[day-1]),[
    [0.5,'¡Qué bien jugamos!'],[5,d.task],[13,'Ahora te toca a ti.'],[20,'¡Hasta pronto!']
  ],d.task);
  assert.equal(parts.length,52);
  assert.equal(parts.at(-1).start+25,900);
  return parts;
}
function nameOf(w){return w.es[0].toUpperCase()+w.es.slice(1)+'.'}
if(require.main===module) {
  for(const d of bank.days) {
    const list=timeline(d.day);
    const counts=list.slice(1,-1).map(p=>p.w.id);
    assert(d.words.every(w=>counts.includes(w.id)));
    console.log(d.day,counts.length,new Set(counts).size,list.at(-1).start+25);
  }
}
module.exports={timeline,bank,prompts};
