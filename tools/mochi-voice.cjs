// Offline assembly; only the fixed script strings go to the narrator, never family data.
const {timeline} = require('./mochi-week.cjs');
const fs = require('node:fs');
const {execFile} = require('node:child_process');
const {promisify} = require('node:util');
const run = promisify(execFile);
const {createHash} = require('node:crypto');
const root = require('node:path').resolve(__dirname,'../artifacts/mochi');
const voice='es-VE-SebastianNeural';
const id=s=>createHash('sha256').update(voice+'-13%'+s).digest('hex').slice(0,20);
const file=s=>root+'/studio/voice/'+id(s)+'.mp3';
async function render(to) {
  fs.mkdirSync(root+'/studio/voice',{recursive:true});
  let lines=new Set();
  for(let day=1;day<=to;day++) for(const p of timeline(day)) for(const l of p.lines) lines.add(l.text);
  const queue=[...lines];
  console.log('Script:',queue.length,'unique lines');
  async function worker(){
    while(queue.length){
      const s=queue.shift(), dest=file(s);
      if(fs.existsSync(dest)&&fs.statSync(dest).size>1500) continue;
      const tmp=dest+'.tmp';
      await run('python',['-m','edge_tts','--voice',voice,'--rate=-13%','--text',s,'--write-media',tmp],{timeout:25000});
      if(fs.statSync(tmp).size<1500) throw new Error('Incomplete audio: '+s);
      fs.renameSync(tmp,dest);
    }
  }
  await Promise.all([worker(),worker(),worker()]);
  console.log('Narration complete:',to);
}
if(require.main===module) render(Number(process.argv[2]||1)).catch(e=>{console.error(e.message);process.exitCode=1});
module.exports={file,root};
