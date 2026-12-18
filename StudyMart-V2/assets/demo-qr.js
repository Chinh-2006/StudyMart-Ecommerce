/* Local QR Code Model 2, version 1-L, mask 0. Demo payload only (not VietQR). */
function demoQrMatrix(text){
 const bytes=[...new TextEncoder().encode(text)];if(bytes.length>17)throw Error('Demo payload too long');
 const bits=[];const put=(value,n)=>{for(let i=n-1;i>=0;i--)bits.push((value>>>i)&1)};
 put(4,4);put(bytes.length,8);for(const b of bytes)put(b,8);put(0,Math.min(4,152-bits.length));while(bits.length%8)bits.push(0);
 const data=[];for(let i=0;i<bits.length;i+=8)data.push(bits.slice(i,i+8).reduce((v,b)=>(v<<1)|b,0));while(data.length<19)data.push(data.length%2===Math.ceil(bits.length/8)%2?0xec:0x11);
 const mul=(x,y)=>{let z=0;while(y){if(y&1)z^=x;y>>=1;x<<=1;if(x&256)x^=285;}return z};
 let g=[1],root=1;for(let i=0;i<7;i++){const next=Array(g.length+1).fill(0);g.forEach((v,j)=>{next[j]^=v;next[j+1]^=mul(v,root)});g=next;root=mul(root,2)}
 const rem=data.concat(Array(7).fill(0));for(let i=0;i<19;i++){const f=rem[i];for(let j=0;j<g.length;j++)rem[i+j]^=mul(g[j],f);}
 const stream=data.concat(rem.slice(19)).flatMap(x=>Array.from({length:8},(_,i)=>(x>>>(7-i))&1));
 const n=21,m=Array.from({length:n},()=>Array(n).fill(null));const set=(x,y,v)=>{if(x>=0&&y>=0&&x<n&&y<n)m[y][x]=v?1:0};
 for(const [cx,cy] of [[3,3],[17,3],[3,17]])for(let y=-4;y<=4;y++)for(let x=-4;x<=4;x++){const d=Math.max(Math.abs(x),Math.abs(y));set(cx+x,cy+y,d!==2&&d!==4)}
 for(let i=8;i<=12;i++){set(i,6,i%2===0);set(6,i,i%2===0)}
 const format=0x77c4,fb=i=>(format>>>i)&1;
 for(let i=0;i<=5;i++)set(8,i,fb(i));set(8,7,fb(6));set(8,8,fb(7));set(7,8,fb(8));for(let i=9;i<15;i++)set(14-i,8,fb(i));
 for(let i=0;i<8;i++)set(n-1-i,8,fb(i));for(let i=8;i<15;i++)set(8,n-15+i,fb(i));set(8,n-8,1);
 let k=0;for(let right=n-1;right>=1;right-=2){if(right===6)right=5;for(let v=0;v<n;v++){const y=((right+1)&2)===0?n-1-v:v;for(let j=0;j<2;j++){const x=right-j;if(m[y][x]===null){m[y][x]=(stream[k++]||0)^((x+y)%2===0?1:0);}}}}
 if(k!==208)throw Error('Invalid QR matrix');return m;
}
function drawDemoQr(canvas,text){const matrix=demoQrMatrix(text),s=8,q=4;canvas.width=canvas.height=(21+2*q)*s;const ctx=canvas.getContext('2d');ctx.fillStyle='#fff';ctx.fillRect(0,0,canvas.width,canvas.height);ctx.fillStyle='#111';matrix.forEach((row,y)=>row.forEach((v,x)=>{if(v)ctx.fillRect((x+q)*s,(y+q)*s,s,s)}));}
if(typeof document!=='undefined')document.addEventListener('DOMContentLoaded',()=>document.querySelectorAll('canvas[data-demo-qr]').forEach(el=>drawDemoQr(el,el.dataset.demoQr)));
if(typeof module!=='undefined')module.exports={demoQrMatrix};
