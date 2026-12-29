// Render one or more episodes into artifacts/mochi. FFmpeg and @napi-rs/canvas required.
const fs=require('node:fs');
const {once}=require('node:events');
const {spawn,execFileSync}=require('node:child_process');
const {file,root}=require('./mochi-voice.cjs');
const {bank,timeline}=require('./mochi-week.cjs');
const {stage}=require('./mochi-stage.cjs');
const fps=12, rate=24000, duration=900, cache=new Map();
const stamp=s=>new Date(Math.round(s*1000)).toISOString().slice(11,23).replace('.',',');
function line(s){
  if(cache.has(s))return cache.get(s);
  const bytes=execFileSync('ffmpeg',['-loglevel','error','-i',file(s),'-ac','1','-ar',String(rate),'-f','s16le','pipe:1']);
  const data=new Int16Array(bytes.buffer,bytes.byteOffset,bytes.length/2);
  let end=data.length;
  while(end && Math.abs(data[end-1])<90)end--;
  end=Math.min(data.length,end+rate/10);
  if(end<rate*.15)throw Error('Silent line '+s);
  const peak=data.subarray(0,end).reduce((a,v)=>Math.max(a,Math.abs(v)),0);
  const gain=Math.min(1.6,24500/peak);
  for(let i=0;i<end;i++)data[i]=Math.round(data[i]*gain*Math.min(1,i/100,(end-i)/100));
  cache.set(s,data.subarray(0,end));
  return cache.get(s);
}
function prepare(day){
  const parts=timeline(day);
  const audio=Buffer.alloc(duration*rate*2), captions=[], track=[];
  for(const p of parts){
    p.timings=[];
    for(const [i,l] of p.lines.entries()){
      const pcm=line(l.text);
      const seconds=pcm.length/rate;
      const start=p.start+l.at;
      const gap=(p.lines[i+1]?.at||p.length)-l.at;
      if(seconds>gap)throw Error('Overlap '+l.text+' '+seconds+' '+gap);
      p.timings.push(seconds);
      Buffer.from(pcm.buffer,pcm.byteOffset,pcm.byteLength).copy(audio,Math.round(start*rate)*2);
      captions.push([captions.length+1,stamp(start)+' --> '+stamp(start+seconds),l.text,''].join('\r\n'));
    }
    if(p.mode>=0 && p.mode<=6) track.push([day,track.length+1,stamp(p.start),p.w.id,p.w.es,p.phrase].join(';'));
  }
  const name=root+'/Mochi-ES-01-'+String(day).padStart(2,'0');
  fs.writeFileSync(name+'.srt',captions.join('\r\n'));
  fs.writeFileSync(name+'-registro.csv','\uFEFFdia;turno;inicio;clave;palabra;frase\r\n'+track.join('\r\n'));
  fs.writeFileSync(name+'.pcm',audio);
  return {parts,name};
}
async function render(day){
  const {parts,name}=prepare(day);
  const draw=stage(day);
  const output=name+'.mp4';
  if(fs.existsSync(output))throw Error('File already present: '+output);
  const ff=spawn('ffmpeg',['-nostdin','-loglevel','error','-n','-f','image2pipe','-framerate',String(fps),
    '-c:v','mjpeg','-threads','3','-i','pipe:0','-f','s16le','-ar',String(rate),'-ac','1','-i',name+'.pcm',
    '-vf','scale=in_range=full:out_range=tv:out_color_matrix=bt709,format=yuv420p','-c:v','libx264','-threads','5',
    '-preset','veryfast','-crf','19','-g','120','-colorspace','bt709','-color_primaries','bt709','-color_trc','bt709',
    '-c:a','aac','-ar','48000','-b:a','96k','-movflags','+faststart','-t','900','-metadata','title='+bank.days[day-1].title,output],
    {stdio:['pipe','ignore','inherit']});
  const done=once(ff,'exit');
  const encode=canvas=>canvas.toBuffer('image/jpeg',90);
  fs.writeFileSync(name+'-portada.png',draw(parts[0],1).toBuffer('image/png'));
  let rendered=0;
  for(const [i,p] of parts.entries()){
    let last='',jpeg;
    for(let n=0;n<p.length*fps;n++){
      const t=n/fps;
      const speaking=p.lines.some((l,j)=>l.at<=t && t<l.at+p.timings[j]);
      const blink=[1.1,2.3,0,1.8,3.6].some(x=>(t+x)%5.7<.16);
      const key=blink||speaking||t<1.35?n:Math.floor(t*2);
      if(last!==key || t===0){
        jpeg=encode(draw(p,t,p.timings));
        rendered++;
        last=key;
      }
      if(!ff.stdin.write(jpeg))await once(ff.stdin,'drain');
    }
    if(i%10===0)console.log('Day',day,'part',i,'/',parts.length,'frames drawn:',rendered);
  }
  ff.stdin.end();
  if((await done)[0]!==0)throw Error('Failed encode day '+day);
  console.log('Finished:',output);
}
(async()=>{
  const start=Number(process.argv[2]||1),end=Number(process.argv[3]||start);
  for(let d=start;d<=end;d++) {
    if(process.argv.includes('--audio'))prepare(d);
    else await render(d);
  }
})().catch(e=>{console.error(e);process.exitCode=1});
