const {createCanvas}=require('../artifacts/mochi/studio/node_modules/@napi-rs/canvas');
const {brush,buddy,object}=require('./mochi-illustrations.cjs');
const {bank,prompts,timeline}=require('./mochi-week.cjs');
const ink='#1a4356', green='#187668', honey='#ffcd61';
const W=1280,H=720;
function label(c,s,x,y,size,color=ink,max=1120,align='center'){
  c.fillStyle=color;c.textAlign=align;c.textBaseline='middle';
  c.font='bold '+size+'px "Arial Rounded MT Bold", "Segoe UI"';
  const fit=c.measureText(s).width;
  if(fit>max)c.font='bold '+Math.floor(size*max/fit)+'px "Arial Rounded MT Bold", "Segoe UI"';
  c.fillText(s,x,y);
}
function background(day){
  const canvas=createCanvas(W,H), c=canvas.getContext('2d');
  const {box,oval,path,withTransform}=brush(c);
  const garden=day===7;
  const wall=c.createLinearGradient(0,0,0,640);
  wall.addColorStop(0,garden?'#aeecff':'#fff8df');wall.addColorStop(1,garden?'#ecf5c8':'#fff0cd');
  c.fillStyle=wall;c.fillRect(0,0,W,H);
  if(!garden){
    box(35,115,320,327,128,'#fffdf5');
    box(51,130,288,295,114,'#bee8fa');
    box(187,130,13,288,5,'#fffdf5');box(51,263,288,12,6,'#fffdf5');
    box(21,390,349,26,10,'#e0b481');
    oval(111,211,40,40,'#ffdc72');
    for (let i=0;i<3;i++)oval(235+i*28,220-i%2*12,29,20,'#fffcf2');
    for (let i=0;i<8;i++)oval(1050+i*21,353-53*Math.sin(i*.82),18,56,'#9cce91',null,.8-i*.22);
    box(1068,360,131,92,19,'#edaa83');
    box(1055,348,157,29,14,'#ffcb99');
  } else {
    oval(1096,166,72,72,'#ffdc72');
    for(const x of [0,1100])oval(x,440,361,201,'#bae1a7');
    for(const x of [0,987])withTransform(x,121,1.05,()=>object(c,'tree'));
  }
  box(0,438,1280,282,0,garden?'#b2df95':'#ebba82');
  box(0,438,1280,14,0,garden?'#8ccc87':'#f7dab0');
  oval(640,503,556,53,garden?'#9dd183':'#dcaa73');
  label(c,'Mochi',52,57,37,green,230,'left');
  label(c,'Día '+day+'  ·  '+bank.days[day-1].title,1227,57,30,green,790,'right');
  return canvas;
}
function stage(day){
  const back=background(day);
  const canvas=createCanvas(W,H),c=canvas.getContext('2d');
  const {box,oval,path,withTransform}=brush(c);
  const drawCharacter=(i,x,y,k,t,speaking,shift=0)=>{
    const blink=(t+shift)%5.7<.16;
    const talk=speaking&&Math.sin(10*t)>0;
    oval(x,y+15,120*k,14*k,'#79502328');
    const nod=speaking?Math.sin(2.2*t+shift)*3:0;
    withTransform(x-150*k,y-280*k+nod,k,()=>buddy(c,i,blink,talk));
  };
  const drawObject=(id,x,y,k,dy=0)=>withTransform(x-150*k,y-150*k+dy,k,()=>object(c,id));
  const towards={apple:'banana',banana:'apple',water:'cup',table:'apple',cup:'water',plate:'banana',bread:'table',milk:'cup',
    red:'cup',yellow:'sun',blue:'cup',green:'plate',color:'cup',sun:'yellow',flower:'table',eat:'bread',drink:'water',want:'water',wash:'apple',
    cut:'bread',open:'bread',close:'bread',i:'banana',you:'milk',please:'water',thanks:'bread',hello:'water',yes:'milk',no:'bread',
    big:'cup',small:'plate',more:'water',one:'banana',two:'table',three:'plate',less:'milk',kitchen:'table',spoon:'table',fork:'plate',
    napkin:'table',fruit:'apple',cheese:'bread',yogurt:'fruit',picnic:'fruit',park:'picnic',basket:'bread',blanket:'blue',grass:'green',tree:'big',play:'park'};
  const friendFor=[0,1,1,2,0,2,0];
  return (p,t,durations=[])=>{
    c.drawImage(back,0,0);
    const m=p.mode, id=p.w.id;
    const line=p.lines.findIndex((l,i)=>l.at<=t&&t<l.at+(durations[i]||1.3));
    const speaking=line>=0;
    if(m===-1||m===7){
      const text=m===-1?bank.days[day-1].title:p.phrase;
      label(c,m===-1?'¡Hola, amigos!':'Una idea para practicar',W/2,168,64,ink);
      if(m===-1)label(c,text,W/2,248,44,green);
      else label(c,text,W/2,245,39,green);
      box(0,553,1280,167,0,'#fff9eb');
      for(const i of [0,1,2]) drawCharacter(i,325+315*i,552,.91,t,speaking&&i===0,i*1.8);
      label(c,m===-1?(t<12?'Escucha y mira':'Di la palabra o señala'):t<19?'Ahora te toca a ti.':'¡Hasta pronto!',640,630,46,green);
      return canvas;
    }
    const friend=friendFor[m];
    const reveal=m===3?5.5:m===5?9:0;
    const show=t>=reveal;
    const pair=(m===2||m===4||m===6||m===5)&&towards[id];
    const phraseTime=[12.3,0,0,12.8,3.9,12.3,12.3][m];
    const displayPhrase=t>=phraseTime;
    const response=[8,5.5,5,9,9,4,9][m]<=t && t<[12.3,8.5,10,12.8,12.5,9,12.3][m];
    box(382,125,516,380,100,'#ffe2a6');
    box(382,112,516,380,100,'#fffdf7');
    box(490,92,300,54,27,green);
    label(c,prompts[m],640,119,25,'#fff',276);
    const lift=Math.sin(Math.min(t,1.35)*Math.PI/1.35)*11;
    drawCharacter(friend,195,500,1.14,t,speaking,1.1);
    drawCharacter((friend+1)%3,1084,500,.76,t,false,2.3);
    if(pair && ['table','plate','bread','banana'].includes(id)){
      const base=id==='table'||id==='bread'?'table':'plate';
      drawObject(base,640,371,.78);
      drawObject(base==='plate'?'banana':id==='bread'?'bread':'apple',640,base==='plate'?351:274,.5,-lift);
    }else if(pair && ['red','green','blue','yellow'].includes(id)){
      drawObject(towards[id],532,307,.7);
      drawObject(id,762,307,.6,-lift);
    }else if(pair){
      drawObject(id,525,307,.69,-lift);
      drawObject(towards[id],755,307,.58,lift*.5);
    }else drawObject(id,640,308,.98,-lift);
    if(m===3&&!show)label(c,'?',1050,182,90,green);
    box(0,535,1280,185,0,'#fffdf6');
    box(0,535,1280,5,0,honey);
    if(show)label(c,p.w.es,640,596,83,ink,990);
    else label(c, m===3?'¿Qué ves aquí?':'¿Qué palabra falta?',640,596,57,ink);
    const prompt=response?(m===5?p.lines[1].text:'Ahora tú'):displayPhrase?p.phrase:m===3?'Mira con atención':m===5?(t<9?'Completa la frase':'¡Eso es!'):t>=4?'Repite conmigo':'Escucha';
    label(c,prompt,640,674,39,green,1155);
    return canvas;
  };
}
if(require.main===module){
  const fs=require('node:fs'), {root}=require('./mochi-voice.cjs');
  for(const day of [1,2,7]){
    const draw=stage(day), parts=timeline(day);
    for(const i of [0,1,17,28,50,51]){
      fs.writeFileSync(root+'/estudio-'+day+'-'+i+'.png',draw(parts[i],13).toBuffer('image/png'));
    }
  }
}
module.exports={stage};
