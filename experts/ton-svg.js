'use strict';
// Millimetres in both views. The front projection looks along the tilted axis.
function drawing(d,front,label){
  const r=d.B/2, a=d.A/2, L=d.L, c=Math.cos(Math.PI/9), s=Math.sin(Math.PI/9);
  const base=L===750?670:450, width=L===750?650:750;
  const x=600-L*c/2, y=515+L*s/2, h=y+a*c-L*s;
  const roller=(r+75)*.8, off=(r+75)*.6;
  const rect=(x,y,w,h,fill='var(--kaart)')=>
    `<rect x="${x}" y="${y}" width="${w}" height="${h}" fill="${fill}"/>`;
  const circle=(x,y,r,fill='var(--kaart)')=>
    `<circle cx="${x}" cy="${y}" r="${r}" fill="${fill}"/>`;
  const txt=(x,y,t)=>`<text x="${x}" y="${y}" text-anchor="middle">${t}</text>`;
  const wheel=(x,y,n)=>circle(x,y,75)+circle(x,y,56,'var(--blauw)')+txt(x,y+17,n);
  const water=(id,h)=>`<g clip-path="url(#${id})"><rect y="${h}" width="1200" height="900" fill="#489ed7" opacity=".32"/><path d="M0 ${h}h1200" stroke-dasharray="27 10" stroke-width="8"/></g>`;
  const id='slice'+L+(front?'f':'s');
  let art='';
  if(front){
    const cy=470;
    art+=rect(600-width/2,1010,width,30);
    for(const sign of [-1,1]){
      const z=600+sign*off;
      art+=rect(585+sign*(width/2-15),cy+roller,30,1010-cy-roller);
      art+=rect(Math.min(z,600+sign*width/2),cy+roller,width/2-off,30);
      art+=wheel(z,cy+roller,1);
    }
    art+=circle(600,cy,r,'var(--blauw)')+circle(600,cy,a);
    art+=`<clipPath id="${id}"><circle cx="600" cy="${cy}" r="${a}"/></clipPath>`+water(id,cy+a-L*s/c);
    art+=txt(600,cy-30,'Ø '+d.A)+txt(600,cy-r+64,4);
    art+=wheel(600,cy+r+75,2)+rect(530,cy+r+150,140,80)+txt(600,cy+r+208,3);
    art+=`<path d="M${600-r} 150v-60 30h${2*r}v30-60"/>`+txt(600,74,'Ø '+d.B);
    art+=txt(600,1100,'5 · '+width);
  }else{
    const rot=`translate(${x} ${y}) rotate(-20)`;
    art+=rect(600+roller*s-base/2,1080,base,30);
    for(const u of [L*.21,L*.79]){
      const X=x+u*c+roller*s, Y=y-u*s+roller*c;
      art+=rect(X-15,Y,30,1080-Y);
    }
    art+=`<g transform="${rot}">`+rect(0,-r,L,2*r,'var(--blauw)')+
      circle(-30,95,30)+txt(-95,110,6)+
      rect(-20,r-55,25,42,'var(--zon)')+txt(-55,r+12,7)+
      rect(L-12,-r,20,r-a)+rect(L-12,a,20,r-a)+
      `<path d="M0 ${-r-30}v-70 35h${L}v35-70M-35 0H${L+60}" stroke-dasharray="22 8"/>`+
      txt(L/2,-r-85,L)+txt(L+60,-r+48,4)+txt(L/2,-36,'Ø '+d.D)+
      `<path d="M${L*.21-88} ${roller}v95 H${L*.79+88}v-95" stroke-width="14" stroke-dasharray="24 8"/>`+
      txt(L*.79+122,roller+110,8)+wheel(L*.21,roller,1)+wheel(L*.79,roller,1)+wheel(L/2,r+75,2)+
      rect(L/2-95,r+150,190,88)+txt(L/2,r+212,3)+'</g>';
    art+=`<clipPath id="${id}"><rect transform="${rot}" width="${L}" y="${-d.D/2}" height="${d.D}"/></clipPath>`+water(id,h);
    art+=`<path d="M${x} ${y}h370m-215 0a155 155 0 0 0 -9.35 -53" stroke-dasharray="12 6"/>`+txt(x+236,y-19,'20°');
    art+=txt(600+roller*s,1170,'5 · '+base);
  }
  const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');
  svg.setAttribute('viewBox','0 0 1200 1200');
  svg.setAttribute('role','img');
  svg.setAttribute('aria-label',label);
  svg.innerHTML='<g stroke="currentColor" fill="none" stroke-width="5" stroke-linejoin="round">'+art+'</g>';
  return svg;
}
