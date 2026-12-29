const {createCanvas}=require('../artifacts/mochi/studio/node_modules/@napi-rs/canvas');
const {brush,buddy,object}=require('./mochi-illustrations.cjs');
const {root}=require('./mochi-voice.cjs');
const {bank}=require('./mochi-week.cjs');
const fs=require('node:fs');
const titles=['La merienda','Los colores','Comer y beber','Pedir con cariño','Grande y pequeño','En la cocina','Un picnic'];
const items=['apple','yellow','cup','please','big','cheese','basket'];
function background(w,h){
  const canvas=createCanvas(w,h),c=canvas.getContext('2d');
  const {oval,withTransform,box}=brush(c);
  c.fillStyle='#fffae6'; c.fillRect(0,0,w,h);
  oval(w*.1,h*.9,w*.46,h*.43,'#bcf0de');
  oval(w*.9,h*.9,w*.36,h*.49,'#ffd38f');
  const center=(s,x,y,size,max,color='#193f53')=>{
    c.textAlign='center';c.textBaseline='middle';c.fillStyle=color;
    c.font='bold '+size+'px "Arial Rounded MT Bold"';
    if(c.measureText(s).width>max)c.font='bold '+Math.floor(size*max/c.measureText(s).width)+'px "Arial Rounded MT Bold"';
    c.fillText(s,x,y);
  };
  return {canvas,c,center,oval,box,withTransform};
}
function write(name,canvas){fs.writeFileSync(root+'/'+name+'.png',canvas.toBuffer('image/png'))}
{
  const {canvas,c,oval,withTransform}=background(800,800);
  oval(400,400,398,398,'#ffe39d');
  withTransform(-50,-54,3,()=>buddy(c,0));
  write('Mochi-perfil',canvas);
}
for (const [lang,title] of [['ES','Aprendizaje y Terapia del Habla'],['EN','Learning & Speech Therapy']]){
  const {canvas,c,center,oval,withTransform,box}=background(2560,1440);
  box(505,524,1550,392,135,'#fff9de');
  center('Mochi',1280,642,127,740,'#187668');
  center(title,1280,790,51,864);
  for(const [i,x] of [[0,633],[1,1825],[2,1982]]){
    const k=i===0?.94:.54;
    withTransform(x-150*k,720-150*k,k,()=>buddy(c,i));
  }
  write('Mochi-banner-'+lang,canvas);
}
for(const {day} of bank.days){
  const {canvas,c,center,oval,withTransform,box}=background(1280,720);
  box(62,64,362,83,41,'#187668');
  center('Mochi · Día '+day,243,106,44,316,'#fff');
  center(titles[day-1],621,248,110,1158);
  oval(913,487,255,209,'#fffdfa');
  withTransform(704,289,1.37,()=>object(c,items[day-1]));
  [0,1,2].forEach((id,i)=>withTransform(14+185*i,361+i*37,1.01-i*.14,()=>buddy(c,id)));
  write('Mochi-ES-01-0'+day+'-miniatura',canvas);
}
