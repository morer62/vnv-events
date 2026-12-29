const {brush,buddy}=require('./mochi-illustrations.cjs');
const ink='#214356', white='#fff8e6', strawberry='#ff7e77', wing='#73caed';
module.exports=function sea(c,id,t){
  const {oval,path,box,withTransform:move}=brush(c);
  const blink=t%5.25<.14, wave=Math.sin(t*2), swell=Math.sin(t*1.45);
  function eye(x,y,k=1){
    if(blink)move(x,y,k,()=>path('M-12 0 Q0 13 12 0',null,ink,5));
    else{oval(x,y,13*k,16*k,ink);oval(x-4*k,y-5*k,4*k,5*k,'white');oval(x+3*k,y+4*k,2*k,2*k,'white')}
  }
  const blush=(x,y,k=1)=>oval(x,y,13*k,7*k,'#ffada9');
  const smile=(x,y,k=1)=>move(x,y,k,()=>path('M-17 -5 Q0 13 17 -5',null,ink,4));
  const face=(x,y,sep,k=1)=>{for(const i of [-1,1]){eye(x+i*sep,y,k);blush(x+i*(sep+13*k),y+20*k,k)}smile(x,y+17*k,k)};
  if(id==='pinguino'){
    buddy(c,1,blink);return;
  }
  if(id==='ballena'){
    move(238,145,1,()=>path('M-25 38 Q-8 22 1 -10 Q-44 -33 -29 -58 Q-7 -56 6 -39 Q14 -62 43 -58 Q49 -34 16 -8 L6 38Z','#469cd1',ink),wave*.12);
    path('M21 149 C8 62 119 56 176 91 Q209 111 248 148 Q271 187 200 204 C150 250 30 235 21 149Z','#5cb5ea',ink);
    path('M21 158 Q112 207 225 187 Q113 274 39 190Z','#c5f0ff');
    path('M21 149 C8 62 119 56 176 91 Q209 111 248 148 Q271 187 200 204 C150 250 30 235 21 149Z',null,ink);
    path('M46 175 Q64 192 98 171',null,ink,4);
    for(const x of [90,116,142])path('M'+x+' 200 l11 16',null,'#83bae0',3);
    for (const i of [-1,1]) move(107,79,1,()=>{path('M0 0 Q-5 -48 -34 -41 Q-12 -23 0 0Z','#69cbee',ink,3);oval(-38,-51,5,8,'#8addff')},i*.58+swell*.06);
    move(145,159,1,()=>path('M-12 0 Q29 0 27 36 Q5 41 -12 0Z','#4588c2',ink),wave*.2);
    eye(72,132);blush(92,155);
  }else if(id==='delfin'||id==='tiburon'){
    const shark=id==='tiburon', body=shark?'#81a8c2':'#60c1df';
    move(229,168,1,()=>path(shark?'M-21 0 L41 -55 Q42 -15 23 9 Q46 31 30 54 L-12 19Z':'M-10 7 Q12 -20 37 -11 L47 12 Q30 22 11 13 Q-3 47 -29 39 Q-24 20 -10 7Z',body,ink),wave*.15);
    path(shark?'M107 113 Q153 58 164 37 Q168 86 201 122Z':'M123 95 Q144 32 187 61 Q155 80 162 115Z',body,ink);
    path(shark?'M24 152 Q65 82 150 99 Q222 109 249 177 Q121 241 24 152Z':'M27 148 Q20 132 57 123 Q63 77 133 81 Q223 86 243 172 Q182 179 149 153 Q88 177 27 148Z',body,ink);
    path(shark?'M25 154 Q131 213 246 178 Q156 236 25 154Z':'M34 149 Q100 149 150 129 Q212 146 238 171 Q190 182 149 154 Q65 171 34 149Z','#e5f7fb');
    if(shark)for(const x of [115,129,143])path('M'+x+' 132 l7 18',null,ink,3);
    move(162,150,1,()=>path('M-5 -5 Q19 12 18 50 L-16 20Z',body,ink),.14*wave);
    eye(85,116,.78);blush(93,138,.8);path('M38 145 Q54 161 82 144',null,ink,4);
  }else if(id==='pulpo'){
    const col='#c990ec';
    for(let i=0;i<8;i++){
      const x=45+i*30,y=209+(i%2)*29;
      move(150,145,1,()=>{
        path('M-11 0 Q-18 72 -2 106 Q23 117 21 89 Q6 102 10 57 L15 0Z',col,ink,4);
        for(let j=0;j<3;j++)oval(0,56+j*14,4,5,'#efc5fa');
      },Math.atan2(150-x,y-145)+.08*Math.sin(t*2+i));
    }
    oval(150,110,90,83,col,ink);face(150,107,32,1.12);oval(116,60,17,9,'#edccff',null,-.45);
  }else if(id==='cangrejo'){
    const red='#ff7760';
    for(const j of [-1,1]){
      for(let i=0;i<3;i++)move(150+j*56,167+i*15,1,()=>{
        if(j<0)c.scale(-1,1);
        path('M0 0 Q48 -9 63 32 L22 23Z',red,ink,4);
      },j*.09*wave);
    }
    for(const j of [-1,1]){
      move(150+j*62,142,1,()=>{
        if(j<0)c.scale(-1,1);
        path('M0 16 Q35 16 52 -29 L40 -40 Q22 -19 -6 -12Z',red,ink);
        path('M37 -39 Q6 -80 38 -113 L52 -75 L73 -110 Q100 -57 69 -36 Q52 -20 37 -39Z',red,ink);
      },j*.1*wave);
    }
    for(const x of [116,184]){box(x-9,94,18,43,8,red,ink);oval(x,90,24,25,'#fff5e1',ink);eye(x,90)}
    oval(150,174,85,65,red,ink);for(const x of [104,196])blush(x,172);
    smile(150,175);oval(150,217,35,9,'#ffb388');
  }else if(id==='foca'){
    const fur='#b9d8e2';
    path('M171 231 Q195 202 235 203 Q266 177 282 215 L248 229 Q283 235 269 264 Q234 258 202 243Z',fur,ink);
    oval(147,208,99,54,fur,ink);oval(118,218,56,27,'#e9fbfe');
    move(130,191,1,()=>oval(20,25,38,17,'#81acba',ink,-.3),swell*.18);
    oval(104,117,77,76,fur,ink);
    for(const x of [75,132]){eye(x,103,.93);blush(x,130,.8)}
    oval(104,147,44,27,'#f8faf1');oval(104,135,12,8,ink);smile(104,154,.75);
    path('M73 147 L25 141 M72 155 L23 159 M135 147 L183 141 M136 155 L185 159',null,ink,3);
  }else if(id==='estrellademar'){
    move(150,150,1,()=>{
      path('M0 -126 Q14 -132 36 -44 Q138 -59 126 -33 Q120 -17 61 28 Q94 137 66 117 L0 72 Q-79 142 -78 105 L-61 28 Q-152 -36 -117 -45 L-36 -44 Q-14 -130 0 -126Z','#f9a755',ink);
      for(const [x,y] of [[0,-83],[0,-54],[-81,-22],[82,-23],[-47,76],[48,75]])oval(x,y,6,6,'#ffe4a1');
      face(0,1,27,.86);
    },swell*.08);
  }else if(id==='caballito'){
    const col='#ffc761';
    move(165,125,1,()=>{
      path('M-10 -29 Q-42 -24 -53 18 Q-83 41 -45 69 Q-24 94 -9 107 Q4 138 24 118 Q33 96 9 96 Q-4 98 7 108 Q-4 114 -19 67 Q36 34 34 -35Z',col,ink);
      path('M21 -5 Q72 -28 69 14 Q68 49 26 27Z','#88dad3',ink);
      path('M-32 -61 L-4 -98 L13 -71 L38 -87 L41 -59 Q70 -28 44 -16 Q6 -8 -26 -28 L-80 -25 L-87 -52Z',col,ink);
      path('M-33 -8 Q-61 43 -34 59 Q-7 65 6 14Z','#fff1aa');
      eye(-4,-47,1.1);blush(13,-26,.8);smile(-65,-40,.48);
      for(const y of [12,31,49])oval(11,y,6,4,'#de8a44');
    },.1*wave);
  }else if(id==='medusa'){
    const lilac='#bb8ee4';
    for(let i=0;i<6;i++){
      move(67+i*33,146,1,()=>path('M0 0 Q-19 40 0 61 Q18 78 -1 119',null,i%2?lilac:'#e8abc6',11),.1*Math.sin(t+i));
    }
    path('M40 139 Q45 37 150 25 Q250 28 260 139 Q246 176 220 152 Q196 185 170 155 Q146 184 122 155 Q92 185 77 152 Q55 178 40 139Z','#d2a6ee',ink);
    oval(100,65,23,11,'#fce2ff',null,-.48);face(150,99,32);
  }else throw Error('Ocean artwork missing: '+id);
};
