// Original layered 2D puppets. Coordinates in an imaginary 300 × 300 square.
const ink='#214356', coral='#ff827c', mint='#81d887', gold='#ffd261', blue='#55bde8';
function brush(c) {
  const withTransform=(x,y,k,fn,r=0)=>{c.save();c.translate(x,y);c.rotate(r);c.scale(k,k);fn();c.restore()};
  const paint=(fill,edge,width=5)=>{if(fill){c.fillStyle=fill;c.fill()} if(edge){c.lineWidth=width;c.strokeStyle=edge;c.stroke()}};
  const oval=(x,y,w,h,color,edge=null,r=0)=>{c.beginPath();c.ellipse(x,y,w,h,r,0,Math.PI*2);paint(color,edge)};
  const box=(x,y,w,h,r,col,edge=null)=>{c.beginPath();c.roundRect(x,y,w,h,r);paint(col,edge)};
  const path=(d,col,edge=null,width=5)=>{const p=new Path2D(d);if(col){c.fillStyle=col;c.fill(p)} if(edge){c.strokeStyle=edge;c.lineWidth=width;c.stroke(p)}};
  const {Path2D}=require('../artifacts/mochi/studio/node_modules/@napi-rs/canvas');
  c.lineJoin='round'; c.lineCap='round';
  return {withTransform,oval,box,path};
}
function buddy(c,id,blink=false,talk=false) {
  const {oval,box,path,withTransform}=brush(c);
  const frog=id===0, cat=id===2, body=frog?mint:cat?'#f7ac62':'#405876';
  if(cat) path('M206 244 Q286 250 265 182 Q251 157 239 181 Q258 215 207 211Z',body,ink);
  for(const x of [105,195]) oval(x,262,34,17,cat?'#fff6e2':frog?mint:gold,ink);
  oval(150,207,80,60,body,ink);
  oval(150,216,51,42,'#fff4d4');
  for(const x of [74,226]) oval(x,206,22,40,body,ink,x===74?.44:-.44);
  if(frog) {
    path('M39 141 Q16 79 53 42 Q94 2 130 57 Q150 52 170 57 Q206 2 247 42 Q286 79 261 141 Q248 217 150 216 Q52 217 39 141Z',mint,ink);
    oval(150,166,100,45,'#fff2c6');
    for(const x of [138,162]) oval(x,123,3,4,ink);
  } else if(cat) {
    path('M44 113 L42 31 Q46 12 108 60 Q150 47 192 60 Q254 12 258 31 L256 113 Q304 200 150 214 Q-4 200 44 113Z',body,ink);
    path('M57 87 L56 44 L91 67Z M243 87 L244 44 L209 67Z','#ffb4b1');
    for(const x of [126,150,174]) oval(x,67,6,14,'#db824e');
    oval(150,171,58,38,'#fff5df');
    path('M138 141 Q150 136 162 141 L150 153Z',ink);
    path('M57 149 L22 141 M55 160 L17 164 M243 149 L278 141 M245 160 L283 164',null,ink,3);
  } else {
    oval(150,118,117,102,body,ink);
    path('M150 95 C102 41 45 93 50 141 C50 229 250 229 250 141 C255 93 198 41 150 95Z','#fff8ee');
    path('M126 141 Q150 126 174 141 Q150 171 126 141Z',gold,ink,3);
    path('M150 13 Q145 2 141 15 M150 13 Q162 0 166 15',null,ink);
    box(92,196,116,22,10,'#57d0ce',ink);
    box(182,202,22,48,9,'#57d0ce',ink);
  }
  for(const x of [90,210]){
    const y=frog?82:114;
    if(blink) {withTransform(x,y,1,()=>path('M-17 3 Q0 17 17 3',null,ink));continue}
    if(frog){oval(x,y,37,40,'#fff9df',ink);oval(x,y,30,34,'#e19b36')}
    oval(x,y,frog?25:19,frog?29:25,'#182e3f');
    oval(x-7,y-9,7,8,'white'); oval(x+8,y+8,3,3,'white');
  }
  for(const x of [68,232]) oval(x,155,19,10,'#fa9d95');
  if(talk) {
    oval(150,169,19,14,ink);
    oval(150,176,11,5,'#ff959f');
  } else path(cat?'M125 157 Q138 176 150 157 Q162 176 175 157':'M116 158 Q150 182 184 158',null,ink,4);
  if(frog) {
    path('M105 204 Q150 224 195 204 L174 234 L150 217 L126 234Z','#ef726e',ink,3);
  }
  if(cat) {
    box(104,198,92,16,8,'#ec716f',ink);
    oval(150,219,15,15,gold,ink);
  }
}
function object(c,id) {
  const {oval,box,path,withTransform}=brush(c);
  const main={red:'#ef665c',yellow:'#ffcd51',green:'#78c766',blue:'#5da7ed'};
  const plate=()=>{oval(150,164,132,80,'#bde9f8',ink);oval(150,157,122,73,'#fffdf1',ink);oval(150,162,76,44,'#d7eef4','#6bbacb')};
  const glass=(liquid)=>{path('M66 51 L88 242 Q150 265 212 242 L234 51Z','#d6f4f9',ink);
    path('M78 113 L98 232 Q150 249 202 232 L222 113Z',liquid);
    oval(150,113,72,17,liquid);oval(150,51,84,22,'#edfbff',ink);
    path('M93 91 L106 172',null,'#fff',10)};
  const leaf=()=>path('M150 65 Q201 4 247 32 Q219 86 150 65Z','#78c766',ink);
  if(id==='apple'){
    path('M150 85 Q69 34 32 113 C8 188 78 286 150 248 C222 286 292 188 268 113 Q231 34 150 85Z','#f65c5b',ink);
    path('M152 83 Q142 46 165 26',null,'#744533',13); leaf();
    oval(70,125,12,27,'#fff2e6',null,.52);oval(62,162,7,7,'#fff2e6');
  } else if(id==='banana'){
    path('M44 61 Q111 216 239 139 L260 125 L274 144 Q199 283 86 220 Q26 176 30 80Z','#ffdb54',ink);
    path('M49 105 Q115 243 221 183',null,'#e7a934',9);
    path('M31 69 L18 40 L41 30 L55 67Z M247 137 L259 124 L275 141 L263 160Z','#82573a',ink);
  } else if(id==='water'){
    path('M150 23 C124 84 49 137 49 185 A101 101 0 1 0 251 185 C251 137 176 84 150 23Z',blue,ink);
    path('M95 160 Q76 199 108 219',null,'#e9faff',14);
    oval(123,119,8,12,'#fff');
  } else if(id==='table'){
    for(const x of [46,220])box(x,99,32,160,9,'#b5764e',ink);
    box(22,79,256,50,15,'#d69964',ink);
    oval(150,76,136,36,'#ffc888',ink);
    path('M68 76 Q133 59 232 76',null,'#e7a96c');
  } else if(id==='cup'||id==='drink') glass(blue);
  else if(id==='milk'){
    box(73,61,152,207,14,'#fbfcf8',ink);box(89,23,119,43,8,'#67bed5',ink);
    box(75,125,148,108,1,'#70cbea');oval(150,175,38,49,'white');
    path('M128 175 Q152 153 172 175 Q155 196 128 175Z','#417d98');
  } else if(id==='plate'||id==='eat') plate();
  else if(id==='bread'||id==='cut'||id==='open'||id==='close'){
    path('M38 250 L38 119 C-5 65 78 21 150 35 C227 16 302 66 262 119 L262 250Z','#db8b47',ink);
    path('M57 228 L57 110 Q17 59 151 58 Q283 59 243 110 L243 228Z','#ffda95');
    for(const [x,y] of [[86,113],[189,157],[129,194],[164,94]]) oval(x,y,8,6,'#e5b97d');
    if(id==='cut')path('M147 38 L147 247',null,'#fff',8);
    if(id==='open'||id==='close'){
      box(21,79,258,198,12,'#f9d59877',ink);
      path(id==='open'?'M21 80 L8 14 L119 48 M279 80 L289 14 L196 48':'M21 80 L125 19 L175 19 L279 80',null,ink);
    }
  } else if(main[id]){oval(150,150,112,112,main[id],ink);oval(95,87,24,14,'#fff8da',null,-.66)}
  else if(id==='color'){
    oval(150,150,123,108,'#ffe6b8',ink);
    Object.values(main).forEach((v,i)=>oval(68+i*55,120+Math.cos(i*1.7)*50,26,26,v,ink));
    oval(190,217,23,19,'#fffdf9',ink);
  } else if(id==='sun'||id==='flower'){
    for(let i=0;i<8;i++)withTransform(150,id==='sun'?150:115,1,()=>oval(0,-79,25,42,id==='sun'?gold:coral,ink),i*Math.PI/4);
    if(id==='flower'){box(143,166,14,120,7,mint,ink);withTransform(140,180,.58,leaf,.42)}
    oval(150,id==='sun'?150:115,63,63,gold,ink);
  } else if(id==='wash') {
    withTransform(29,46,.82,()=>object(c,'apple'));
    for(const x of [80,157,220])withTransform(x,8,.29,()=>object(c,'water'));
  } else if(id==='small'||id==='big'){
    withTransform(14,144,.42,()=>object(c,'cup'));
    withTransform(115,63,.60,()=>object(c,'cup'));
    oval(id==='small'?76:204,id==='small'?205:150,id==='small'?63:92,id==='small'?72:101,null,'#e88b3d');
  } else if(['one','two','three','more','less'].includes(id)){
    const n={one:1,two:2,three:3,more:3,less:1}[id];
    for(let i=0;i<n;i++)withTransform(150-n*46+i*92,90,.31,()=>object(c,'apple'));
    if(id==='more'||id==='less')path('M121 225 L179 225 '+(id==='more'?'M150 196 L150 254':''),null,ink,13)
  } else if(id==='fork'||id==='spoon'){
    box(132,106,36,166,16,'#accad2',ink);
    if(id==='fork'){
      path('M108 26 L108 96 Q150 156 192 96 L192 26 M136 26 L136 84 M164 26 L164 84',null,ink,13);
    }else oval(150,88,58,77,'#e2edf0',ink);
  } else if(id==='napkin'||id==='blanket'){
    box(33,38,234,224,16,id==='napkin'?'#fff':'#4bb6e2',ink);
    for(let i=0;i<4;i++) box(59+i*54,47,12,205,5,id==='napkin'?'#f3e7c9':'#9ed9eb');
    if(id==='napkin')path('M37 257 L260 43',null,'#d7caa9');
  } else if(id==='basket'||id==='picnic'){
    oval(150,118,90,86,null,'#a96f41');
    if(id==='picnic')withTransform(74,58,.52,()=>object(c,'apple'));
    box(39,112,222,140,26,'#f1b670',ink);
    for(let y=145;y<238;y+=31)box(50,y,200,9,5,'#d38c54');
    box(22,105,256,30,15,'#f6c98d',ink);
  } else if(id==='cheese'){
    path('M27 235 L27 132 L216 44 L272 107 L272 235Z',gold,ink);
    path('M27 132 L216 44 L272 107 L27 132Z','#fff8a6',ink);
    for(const [x,y] of [[62,171],[148,200],[219,152]])oval(x,y,17,17,'#dca43c');
  } else if(id==='yogurt'){
    glass('#fff7e7'); box(83,142,134,61,14,'#ff909d');
    withTransform(121,146,.19,()=>object(c,'apple'));
  } else if(id==='fruit'){
    withTransform(66,57,.69,()=>object(c,'apple'));withTransform(12,86,.74,()=>object(c,'banana'));
  } else if(id==='grass'||id==='tree'||id==='park'){
    if(id!=='grass'){box(129,129,43,131,7,'#b4784f',ink);
      for(const [x,y] of [[85,112],[211,112],[150,70]])oval(x,y,63,62,mint,ink)}
    for(let i=0;i<6;i++)oval(56+38*i,235,18,46,'#6db858',ink,.45*(i%2?1:-1));
    if(id==='park')withTransform(188,5,.36,()=>object(c,'sun'));
  } else if(id==='kitchen'){
    box(26,74,248,188,19,'#fff9e4',ink);
    box(33,157,233,99,12,'#62c4b6',ink);box(35,118,231,40,9,'#f3b376',ink);
    box(73,37,38,92,16,'#b9d7e4',ink);box(84,33,64,19,8,'#b9d7e4',ink);
    box(58,170,77,68,8,'#fff9e4',ink);box(169,170,77,68,8,'#fff9e4',ink);
  } else if(id==='play'){
    oval(150,150,113,113,'#6bcae7',ink);oval(150,150,61,61,gold,ink);oval(150,150,21,21,coral,ink);
  } else if(id==='yes'||id==='no'){
    oval(150,150,108,108,id==='yes'?'#99e6a3':'#ffd298',ink);
    path(id==='yes'?'M86 145 L131 190 L217 100':'M92 150 L208 150',null,ink,21);
  } else if(id==='i'||id==='you'||id==='hello'||id==='want'||id==='please'||id==='thanks'){
    withTransform(20,32,.86,()=>buddy(c,id==='you'?1:id==='i'?0:2));
    if(id==='want'||id==='please'||id==='thanks')path('M150 272 C56 206 112 158 150 198 C188 158 244 206 150 272Z',coral,ink,4);
    if(id==='hello')path('M243 120 L275 105 M232 84 L254 54',null,'#e2913a',9);
  } else throw new Error('Artwork missing: '+id);
}
module.exports={brush,buddy,object};
