
const fs=require('fs'),zlib=require('zlib');
const src=fs.readFileSync('scripts/qa/verify-motion-frames.mjs','utf8');
const fn=src.slice(src.indexOf('function decodePng'), src.indexOf('const lum255'));
const decodePng=new Function('zlib',fn+'\\nreturn decodePng;')(zlib);
const dir='storage/qa/20261218T130429Z-15928/glow/dashboard';
const fr=[]; for(let k=0;k<=14;k++) fr.push(decodePng(fs.readFileSync(dir+'/seek-'+String(k).padStart(2,'0')+'.png')));
for(let k=1;k<=14;k++){const A=fr[k-1],B=fr[k];let max=0,at=null;for(let y=0;y<900;y++)for(let x=0;x<1440;x++){const i=(y*1440+x)*4;const m=Math.max(Math.abs(A.data[i]-B.data[i]),Math.abs(A.data[i+1]-B.data[i+1]),Math.abs(A.data[i+2]-B.data[i+2]));if(m>max){max=m;at=[x,y];}} const i=(at[1]*1440+at[0])*4; console.log(k,'max',max,'at',at.join(','),'colors',[A.data[i],A.data[i+1],A.data[i+2]].join(','),'->',[B.data[i],B.data[i+1],B.data[i+2]].join(','));}
