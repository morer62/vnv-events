const {createCanvas}=require('../artifacts/mochi/studio/node_modules/@napi-rs/canvas');
const {brush,buddy}=require('./mochi-illustrations.cjs');
const {root,timeline,cues}=require('./mochi-animales.cjs');
const fs=require('node:fs');
const W=1280,H=720,ink='#193c51',ivory='#fffcf3';
const theme=[
  ['#fff2d3','#ffe1a2','#e5b781','#147969'],
  ['#c9ecfa','#eaf6d0','#9ccb88','#21684c'],
  ['#ffe1ab','#fff0cf','#dbb569','#9b4d28'],
  ['#d4f6de','#fff6da','#93cf89','#186951'],
  ['#bceaf6','#defafa','#7cd1dc','#1c6686']
];
const renderer=id=>{
  if(['pinguino','delfin','ballena','tiburon','pulpo','cangrejo','foca','estrellademar','caballito','medusa'].includes(id))return require('./mochi-animales-mar.cjs');
  if(['perro','gato','conejo','hamster','tortuga','pez','canario','raton','cobaya','periquito','vaca','caballo','cerdo','oveja','cabra','gallina','gallo','pato','burro','pavo'].includes(id))return require('./mochi-animales-tierra.cjs');
  return require('./mochi-animales-naturaleza.cjs');
};
function label(c,text,x,y,size,fill=ink,max=1160,align='center'){
  c.fillStyle=fill;c.textAlign=align;c.textBaseline='middle';
  c.font='bold '+size+'px "Arial Rounded MT Bold","Segoe UI"';
  if(c.measureText(text).width>max)c.font='bold '+Math.floor(size*max/c.measureText(text).width)+'px "Arial Rounded MT Bold","Segoe UI"';
  c.fillText(text,x,y);
}
function scenery(g){
  const canvas=createCanvas(W,H),c=canvas.getContext('2d');
  const {oval,box,path,withTransform:move}=brush(c);
  const [top,bottom,ground,accent]=theme[g];
  const grad=c.createLinearGradient(0,0,0,490);
  grad.addColorStop(0,top);grad.addColorStop(1,bottom);c.fillStyle=grad;c.fillRect(0,0,W,H);
  if(g!==4){
    if(g===0){
      box(45,120,280,270,105,ivory);box(59,135,252,242,90,'#bde4f8');
      box(177,135,12,244,0,ivory);box(59,236,252,13,0,ivory);box(31,372,310,18,8,'#d9a874');
      oval(118,196,33,33,'#ffdf6b');
    }else{
      oval(1110,170,62,62,'#ffd36a');
      for(const x of [110,941]){oval(x,416,330,112,'#b6dd8f');oval(x+205,430,240,87,'#c7e79d')}
      for(const x of [188,970])for(let i=0;i<3;i++)oval(x+39*i,162-i%2*16,63,28,'#fffcf3');
      if(g===1){
        box(904,244,205,180,10,'#f3916a');path('M875 252 L1006 155 L1132 252Z','#c85940');
        box(965,310,80,115,10,'#ffedc4');box(996,310,16,113,0,'#ecbb8c');box(982,263,46,36,6,ivory);
        for(let x=33;x<432;x+=80)box(x,340,28,100,6,'#fff3d6');
        box(0,364,450,16,7,'#fff3d6');
      }
      if(g===2||g===3){
        for(const x of [125,1135]){
          box(x-21,226,42,210,8,'#bb916c');
          for(const j of [-1,1])oval(x+j*58,223,80,g===2?43:68,'#71b578');
          oval(x,189,93,g===2?43:82,'#86c480');
        }
      }
    }
  }else{
    for(const x of [80,240,1010,1160])for(let i=0;i<3;i++)oval(x+i*14,335-86*i,12+i*2,12+i*2,'#fffcf399');
    for(const x of [68,251,1020,1210])for(let i=0;i<4;i++)oval(x+i*19,379,19,94,'#80d6ba',null,(i-2)*.25);
  }
  box(0,414,1280,306,0,ground);
  if(g===0)box(0,414,1280,13,0,'#ffd996');
  if(g===4)box(0,414,1280,100,0,'#f7dfaf');
  oval(640,474,505,39,'#43617415');
  box(0,518,1280,202,0,ivory);box(0,518,1280,5,0,'#ffc95e');
  label(c,'Mochi',48,51,41,accent,200,'left');
  return canvas;
}
function buildStage(){
  const back=theme.map((_,i)=>scenery(i));
  const canvas=createCanvas(W,H),c=canvas.getContext('2d');
  const {oval,box,path,withTransform:move}=brush(c);
  function puppet(i,x,y,k,t,speak=false){
    const blink=(t+1.5*i)%5.4<.13, talk=speak && Math.sin(t*10)>0;
    oval(x,y+5,112*k,12*k,'#25547420');
    move(x-k*150,y-k*280+(speak?3*Math.sin(t*2.3):0),k,()=>buddy(c,i,blink,talk));
  }
  function animal(id,x,y,k,t){
    const bounce=Math.sin(Math.min(t,1.2)*Math.PI/1.2)*12;
    const float=['pez','medusa','delfin','mariposa','abeja','ballena','tiburon','caballito'].includes(id)?7*Math.sin(t*1.65):0;
    oval(x,y+k*139,106*k,12*k,'#153a4c14');
    move(x-150*k,y-150*k-bounce+float,k,()=>renderer(id)(c,id,t));
  }
  return (p,t)=>{
    const g=p.g??0, accent=theme[g][3],intro=p.kind==='intro',end=p.kind==='end';
    const speaking=p.lines.some((l,i)=>t>=l.at && t<l.at+(p.timings?.[i]??1.45));
    c.drawImage(back[g],0,0);
    if(intro||end||p.kind==='chapter'){
      if(!intro&&!end)label(c,'Grupo '+(g+1)+' de 5',1226,50,29,accent,460,'right');
      label(c,intro?'¡Conoce a 50 animales!':end?'¡Lo hiciste muy bien!':p.group.title,640,123,64,ink,1120);
      label(c,intro?'Con Mochi y sus amigos':end?'¿Cuál fue tu favorito?':'Diez animales nuevos',640,197,39,accent);
      if(p.kind==='chapter'){
        const a=p.group.animals;
        for(const [i,n] of [0,4,8].entries())animal(a[n].id,320+320*i,350,.80,t+i);
      }else for(let i=0;i<3;i++)puppet(i,325+i*315,480,.88,t,speaking&&i===0);
      const bottom=intro?(t<9.9?'Mira y escucha':'Repite o señala'):end?(t<16?'Dime su nombre y haz un gesto.':'¡Hasta pronto!'):'¡Vamos a descubrirlos!';
      label(c,bottom,640,613,52,accent);
      return canvas;
    }
    label(c,p.group.title,640,51,30,accent,780);
    if(p.kind==='review'){
      label(c,'¡A jugar!',1228,51,30,accent,210,'right');
      const answer=t>=6;
      for(const [i,a] of p.pair.entries()){
        const x=395+i*490;
        box(x-189,115,378,364,67,answer&&p.target===a?'#ffe599':ivory);
        animal(a.id,x,291,.97,t);
        if(answer)label(c,a.word,x,450,34,ink,350);
      }
      label(c,answer?'¡Aquí está!':p.question,640,586,55,ink);
      label(c,answer?p.target.word:'Señala con el dedo',640,660,40,accent);
      return canvas;
    }
    const host=p.a.id==='rana'?2:(g+p.i)%3,second=(host+1)%3;
    const cue=p.lines.filter(l=>t>=l.at).length-1,phase=Math.max(0,cue);
    const guessing=phase===5;
    label(c,p.num+' de 50',1228,51,32,accent,235,'right');
    box(367,98,546,388,86,'#ffffff92');
    box(375,95,530,380,78,ivory);
    box(476,78,328,54,26,accent);
    label(c,cues[phase],640,105,27,'white',294);
    puppet(host,191,470,1.08,t,speaking);
    puppet(second,1097,470,.81,t,false);
    animal(p.a.id,640,301,1.08,t);
    if(guessing)label(c,'?',1099,190,80,accent);
    label(c,guessing?'¿Qué animal es?':p.a.word,640,584,guessing?61:83,ink,1100);
    let bottom=['Escucha','Repite conmigo','Ahora tú',p.a.phrase,p.a.second,'Dilo en voz alta','¡Muy bien!'][phase];
    label(c,bottom,640,663,41,accent,1160);
    return canvas;
  };
}
function cover(){
  const canvas=createCanvas(W,H),c=canvas.getContext('2d');
  const {oval,box,withTransform:move}=brush(c);
  c.fillStyle='#fff7dc';c.fillRect(0,0,W,H);
  oval(1180,650,500,390,'#a3e8d0');oval(60,740,570,392,'#ffd571');
  box(56,42,277,79,38,'#167261');label(c,'Mochi',194,81,50,'white');
  label(c,'50 animales',640,220,132,ink);
  label(c,'¡Escucha y repite!',640,324,57,'#186e5e');
  move(16,359,1.12,()=>buddy(c,0));
  move(348,363,1.08,()=>renderer('elefante')(c,'elefante',1));
  move(680,355,1.12,()=>renderer('leon')(c,'leon',1));
  move(968,364,1,()=>renderer('pulpo')(c,'pulpo',1));
  return canvas;
}
if(require.main===module){
  const draw=buildStage();
  const scenes=timeline();
  const selected=scenes.filter(p=>p.kind==='intro'||p.kind==='review'||p.num%10===1||p.num===49);
  for(const p of selected){
    const t=p.kind==='animal'?11:p.kind==='review'?2:10;
    fs.writeFileSync(root+'/studio/animales-'+p.start+'.png',draw(p,t).toBuffer('image/png'));
  }
  fs.writeFileSync(root+'/Mochi-Animales-miniatura.png',cover().toBuffer('image/png'));
}
module.exports={buildStage,cover,renderer};
