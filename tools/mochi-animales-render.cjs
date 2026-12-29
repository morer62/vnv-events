// Local video production only. No upload or changes to the website.
const fs=require('node:fs'),assert=require('node:assert/strict');
const {execFileSync,spawn}=require('node:child_process');
const {once}=require('node:events');
const {timeline,root,file,voice}=require('./mochi-animales.cjs');
const {buildStage}=require('./mochi-animales-stage.cjs');
const parts=timeline(),name=root+'/Mochi-Animales',fps=12,rate=24000;
const stamp=t=>new Date(Math.round(t*1000)).toISOString().slice(11,23).replace('.',',');
const ff=(args)=>execFileSync('ffmpeg',['-nostdin','-loglevel','error',...args]);
function assemble(){
  const audio=Buffer.alloc(rate*2*1500),lines=[],words=[],cache=new Map();
  for(const p of parts){
    p.timings=[];
    for(const [i,l] of p.lines.entries()){
      let pcm=cache.get(l.text);
      if(!pcm){
        const bytes=ff(['-i',file(l.text),'-ar',String(rate),'-ac','1','-f','s16le','pipe:1']);
        const s=new Int16Array(bytes.buffer,bytes.byteOffset,bytes.length/2);
        let start=0,end=s.length;
        while(start<end&&Math.abs(s[start])<70)start++;
        while(end>start&&Math.abs(s[end-1])<70)end--;
        start=Math.max(0,start-1200);end=Math.min(end+1600,s.length);
        assert(end-start>rate*.15,l.text);
        const clip=s.subarray(start,end);
        const peak=clip.reduce((a,b)=>Math.max(a,Math.abs(b)),0);
        const scale=Math.min(1.6,23600/peak);
        for(let n=0;n<clip.length;n++)clip[n]=Math.round(clip[n]*scale*Math.min(1,n/120,(clip.length-1-n)/120));
        pcm=Buffer.from(clip.buffer,clip.byteOffset,clip.byteLength);
        cache.set(l.text,pcm);
      }
      const length=pcm.length/(2*rate);
      const gap=(p.lines[i+1]?.at??p.duration)-l.at;
      assert(length<gap-.08,'Overlapping speech: '+l.text+' '+length+' > '+gap);
      const pos=p.start+l.at;
      pcm.copy(audio,Math.round(pos*rate)*2);
      p.timings.push(length);
      lines.push([lines.length+1,stamp(pos)+' --> '+stamp(pos+length),l.text,''].join('\r\n'));
    }
    if(p.kind==='animal')words.push([p.num,p.group.title,stamp(p.start),p.a.word,p.a.phrase,p.a.second].join(';'));
  }
  assert.equal(words.length,50);assert.equal(lines.length,383);
  fs.writeFileSync(name+'.srt',lines.join('\r\n'));
  fs.writeFileSync(name+'-registro.csv','\uFEFFnúmero;grupo;inicio;animal;frase 1;frase 2\r\n'+words.join('\r\n'));
  fs.writeFileSync(root+'/studio/animales.pcm',audio);
  fs.writeFileSync(root+'/studio/animales-timing.json',JSON.stringify(parts));
  console.log('Audio:',voice,cache.size,'clips,',lines.length,'cues,',words.length,'animals.');
}
const clipPath=i=>root+'/studio/animales-segmento-'+i+'.mp4';
async function render(id){
  const group=JSON.parse(fs.readFileSync(root+'/studio/animales-timing.json','utf8')).filter(p=>p.g===id||p.kind==='intro'&&id===0||p.kind==='end'&&id===4);
  const draw=buildStage(),out=clipPath(id);
  if(fs.existsSync(out))throw Error('File already exists: '+out);
  const ff=spawn('ffmpeg',['-nostdin','-loglevel','error','-n','-f','image2pipe','-framerate',String(fps),
    '-c:v','mjpeg','-threads','2','-i','pipe:0','-vf','scale=in_range=full:out_range=tv:out_color_matrix=bt709,format=yuv420p',
    '-c:v','libx264','-threads','3','-preset','veryfast','-crf','18','-g','120','-colorspace','bt709','-color_primaries','bt709','-color_trc','bt709',out],
    {stdio:['pipe','ignore','inherit']});
  const done=once(ff,'exit');
  for(const p of group){
    let frame;
    for(let n=0;n<p.duration*fps;n++){
      const t=n/fps;
      const speaking=p.lines.some((l,j)=>l.at<=t && t<l.at+p.timings[j]);
      if(n%2===0||speaking||t<1.3)frame=draw(p,t).toBuffer('image/jpeg',91);
      if(!ff.stdin.write(frame))await once(ff.stdin,'drain');
    }
    if(p.kind==='animal')console.log('Animated',p.num,p.a.word);
  }
  ff.stdin.end();assert.equal((await done)[0],0);
  console.log('Segment ready:',id);
}
function finish(){
  const clips=[0,1,2,3,4].map(clipPath);
  const concat=clips.map(s=>"file '"+s.replaceAll('\\','/')+"'").join('\n');
  fs.writeFileSync(root+'/studio/animales-join.txt',concat);
  ff(['-n','-f','concat','-safe','0','-i',root+'/studio/animales-join.txt',
    '-f','s16le','-ar',String(rate),'-ac','1','-i',root+'/studio/animales.pcm',
    '-c:v','copy','-c:a','aac','-ar','48000','-b:a','96k','-movflags','+faststart','-t','1500',
    '-metadata','title=50 animales con Mochi · Escucha y repite',name+'.mp4']);
  const report=JSON.parse(execFileSync('ffprobe',['-v','error','-show_streams','-show_format','-of','json',name+'.mp4']));
  const [v,a]=report.streams;
  assert.equal(+report.format.duration,1500);assert.equal(+v.duration,1500);assert.equal(+a.duration,1500);assert.equal(+v.nb_frames,18000);
  ff(['-xerror','-i',name+'.mp4','-f','null','-']);
  console.log('Video verified: 25:00, 18000 frames, 50 animals.',name+'.mp4');
}
(async()=>{
  const mode=process.argv[2];
  if(mode==='audio')assemble();
  else if(mode==='finish')finish();
  else if(mode==='render'){
    const ids=[0,1,2,3,4];
    const worker=async()=>{while(ids.length)await render(ids.shift())};
    await Promise.all([worker(),worker(),worker()]);
  }else throw Error('Specify audio, render or finish.');
})().catch(e=>{console.error(e.message);process.exitCode=1});
