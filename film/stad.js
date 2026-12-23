/* Achtergrond per stad voor onze films (0.345, John 23-12): dichte wijken waar onze klanten wonen, naast strand en savanne: een mengsel. Zelf getekend. */
(function(){
"use strict";
var TAU=Math.PI*2;
var rnd=function(i){var s=Math.sin(i*127.1+311.7)*43758.5453;return s-Math.floor(s)};
/* b: hoeveel bomen (0 tot 1), palm: deel palmen, hoog: kans op hoogbouw, plat: deel platte daken, dak: kleur daken, muur: kleur huizen, heuvel: huizen op heuvels, draad: stroomdraden */
var P={
 kumasi:{b:.85,palm:.3,hoog:.05,plat:.25,dak:["#8a4b36","#9a5a3c","#7a4a3a"],muur:["#d3a878","#c99a6c","#dbb98c"],heuvel:12,draad:1},
 conakry:{moskee:1,b:0,palm:0,hoog:.08,plat:.45,dak:["#8d6a58","#7d5a4c","#9a7660"],muur:["#cfa57a","#c4966c","#d8b48a"],heuvel:0,draad:1},
 dakar:{moskee:1,b:.10,palm:.6,hoog:.10,plat:1,dak:["#b79a78"],muur:["#e6cfa6","#dcc096","#ead8b6"],heuvel:0,draad:1},
 lagos:{b:.16,palm:.8,hoog:.26,plat:.5,dak:["#8a5844","#7b5a50","#96684c"],muur:["#cfa478","#c0946e","#d9b88e"],heuvel:0,draad:1},
 nairobi:{b:.45,palm:.05,hoog:.34,plat:.65,dak:["#8a5a48","#7c6258"],muur:["#cbaa86","#bf9a78","#d6b894"],heuvel:8,draad:1},
 kampala:{b:.55,palm:.25,hoog:.12,plat:.3,dak:["#9c4f38","#8a4632","#a85c40"],muur:["#d0a67a","#c4966c","#dab88c"],heuvel:34,draad:1},
 kitale:{b:.75,palm:0,hoog:0,plat:.2,dak:["#8a6a58","#7d5444","#946f58"],muur:["#cda378","#c0946a","#d6b286"],heuvel:14,draad:1},
 kigali:{b:.5,palm:.05,hoog:.07,plat:.15,dak:["#a5543a","#994a34","#b06246"],muur:["#dcbc92","#d0aa80","#e4caa2"],heuvel:46,draad:0},
 stad:{b:.3,palm:.35,hoog:.14,plat:.5,dak:["#8a5442","#7d5a4c","#96664c"],muur:["#cfa579","#c3966c","#dab88d"],heuvel:0,draad:1}};
function keuze(){var s="";try{s=new URLSearchParams(location.search).get("stad")||""}catch(e){}
 if(!P[s])try{s=sessionStorage.getItem("he_film_stad")||""}catch(e){}
 return P[s]?s:"stad"}
var NU=null;
function hex(h){return[1,3,5].map(function(i){return parseInt(h.substr(i,2),16)})}
function meng(a,b,u){if(u<=0)return a;a=hex(a);b=hex(b);return"#"+a.map(function(v,i){return("0"+Math.round(v+(b[i]-v)*u).toString(16)).slice(-2)}).join("")}
/* x: tekenvlak, y: onderkant, o.t tijd, o.schuif verschuiving, o.tint [kleur, sterkte 0-1], o.licht ramen aan 0-1, o.s schaal, o.stad vaste stad */
function schets(x,y,o){if(!NU)NU=keuze();var c=P[o.stad||NU]||P.stad,s=o.s||1,sch=(o.schuif||0)/s,tk=o.tint||["#e6c094",0],aan=o.licht||0,W=360/s,sd=(o.zaad||0)+Object.keys(P).indexOf(o.stad||NU)*13,HA="#e6c094";
 var k=function(f,ver){return meng(meng(f,HA,ver),tk[0],tk[1])};
 function boom(a,b,g,i,f){x.fillStyle=x.strokeStyle=f;if(rnd(i+41)<c.palm){var h=g*1.55,q=(rnd(i)-.5)*12;x.lineWidth=3.2;x.lineCap="round";x.beginPath();x.moveTo(a,b);x.quadraticCurveTo(a+q*.2,b-h*.6,a+q,b-h);x.stroke();for(var j=0;j<9;j++){var u=-Math.PI*1.12+j*Math.PI*1.24/8+Math.sin((o.t||0)*.7+j+i)*.03,l=g*.5,ex=a+q+Math.cos(u)*l,ey=b-h+Math.sin(u)*l*.62+l*.24;x.beginPath();x.moveTo(a+q,b-h);x.quadraticCurveTo(a+q+Math.cos(u)*l*.6,b-h+Math.sin(u)*l*.7-4,ex,ey);x.quadraticCurveTo(a+q+Math.cos(u)*l*.55,b-h+Math.sin(u)*l*.5+3,a+q,b-h);x.fill()}return}
  x.fillRect(a-2.4,b-g*.6,4.8,g*.6);[[0,-.92,.36],[-.32,-.72,.31],[.33,-.74,.32],[-.12,-.6,.33],[.16,-1.02,.25],[-.24,-.96,.25]].forEach(function(q,j){x.beginPath();x.ellipse(a+q[0]*g*1.05,b+q[1]*g+Math.sin((o.t||0)*.7+j+i)*.4,q[2]*g,q[2]*g*.84,0,0,TAU);x.fill()})}
 function pand(a,b,w,h,i,ver,klein){var hoog=rnd(i+11)<c.hoog&&!klein,plat=hoog||rnd(i+12)<c.plat,m=k(c.muur[i%c.muur.length<0?0:i%c.muur.length],ver),d=k(c.dak[Math.floor(rnd(i+13)*c.dak.length)],ver),r=k("#6d4a3a",ver*.9);if(hoog){h*=1.75+rnd(i+14)*.8;w*=.86}
  x.fillStyle=m;x.fillRect(a,b-h,w,h+60);x.fillStyle=k("#8a5a40",Math.min(1,ver+.45));x.fillRect(a+w*.8,b-h,w*.2,h+60);
  if(plat){x.fillStyle=d;x.fillRect(a-1.5,b-h-3,w+3,5);if(rnd(i+15)<.55&&!klein){var q=a+w*(.2+rnd(i+16)*.4);x.fillStyle=k("#3f4a50",ver);x.fillRect(q,b-h-9,2,7);x.fillRect(q+9,b-h-9,2,7);x.beginPath();x.roundRect(q-2,b-h-21,15,13,3);x.fill()}else if(!klein){x.strokeStyle=r;x.lineWidth=1.1;x.beginPath();for(var j=0;j<4;j++){x.moveTo(a+5+j*(w-10)/3,b-h-3);x.lineTo(a+5+j*(w-10)/3,b-h-10-rnd(i+j)*4)}x.stroke()}}
  else{x.fillStyle=d;x.beginPath();if(rnd(i+17)<.5){x.moveTo(a-5,b-h+2);x.lineTo(a+w*.5,b-h-w*.24);x.lineTo(a+w+5,b-h+2)}else{x.moveTo(a-5,b-h-w*.16);x.lineTo(a+w+5,b-h-2);x.lineTo(a+w+5,b-h+3);x.lineTo(a-5,b-h+3)}x.closePath();x.fill()}
  var rw=klein?4:7,rh=klein?5:9,st=klein?11:17,n=Math.max(1,Math.floor((w-6)/st));for(var v=0;v*(rh+11)<h-14&&v<9;v++)for(j=0;j<n;j++){var u=rnd(i*7+v*13+j*3);if(u<.14)continue;x.fillStyle=aan>0&&u>.55?meng(r,"#f0b160",aan*(.55+u*.4)):r;x.fillRect(a+6+j*st,b-h+9+v*(rh+11),rw,rh)}}
 function rij(b,st,h0,h1,ver,par,zd,klein){var off=sch*par,i0=Math.floor((off-90)/st),i1=Math.ceil((off+W+60)/st);for(var i=i0;i<=i1;i++){var n=((i%97)+97)%97+zd+sd;pand(i*st-off+(rnd(n)-.5)*st*.3,b,st*(.96+rnd(n+1)*.34),h0+rnd(n+2)*(h1-h0),n,ver,klein)}}
 function bomen(b,st,g,ver,par,zd){if(!c.b)return;var off=sch*par,i0=Math.floor((off-60)/st),i1=Math.ceil((off+W+60)/st);for(var i=i0;i<=i1;i++){var n=((i%97)+97)%97+zd+sd;if(rnd(n+5)<c.b)boom(i*st-off+rnd(n+6)*st*.6,b,g*(.75+rnd(n+7)*.5),n,k(rnd(n+8)<.5?"#6f7350":"#7d7a52",ver))}}
 x.save();x.translate(0,y);x.scale(s,s);
 /* heuvels met huizen: Kigali en Kampala vooral */
 if(c.heuvel){var hy=function(a){a+=sch*.12;return-70-c.heuvel*(.9+.7*Math.sin(a*.013+1)+.35*Math.sin(a*.031+2))};x.fillStyle=k("#b08a62",.52);x.beginPath();x.moveTo(-60,60);for(var a=-60;a<=W+60;a+=8)x.lineTo(a,hy(a));x.lineTo(W+60,60);x.closePath();x.fill();
  if(c.heuvel>20)for(var r=0;r<5;r++)for(var i=Math.floor((sch*.12-20)/23);i<(sch*.12+W+30)/23;i++){var n=((i%97)+97)%97+r*31;if(rnd(n+3)<.24)continue;a=i*23-sch*.12+rnd(n)*13;var b=hy(a)+9+r*15+rnd(n+1)*5;if(b>-22)continue;x.fillStyle=k(c.muur[n%3],.36);x.fillRect(a,b,11,7);x.fillStyle=aan>0&&rnd(n+9)>.4?meng(k(c.muur[n%3],.36),"#f0b160",aan*.8):k("#7d5a48",.4);x.fillRect(a+3,b+2,3,3);x.fillStyle=k(c.dak[n%c.dak.length],.34);x.beginPath();x.moveTo(a-2,b);x.lineTo(a+5.5,b-5);x.lineTo(a+13,b);x.fill();if(rnd(n+4)<c.b*.7){x.fillStyle=k("#74764f",.4);x.beginPath();x.arc(a+17,b+1,4.6,0,TAU);x.fill()}}}
 /* moskee in de verte: Conakry en Dakar */
 function moskee(a){var m=k("#eadcc0",.30),d=k("#4f7d6a",.34),w=k("#7d5f48",.42);x.fillStyle=m;x.fillRect(a,-96,78,130);x.fillStyle=d;x.beginPath();x.moveTo(a+16,-96);x.bezierCurveTo(a+8,-124,a+30,-128,a+39,-142);x.bezierCurveTo(a+48,-128,a+70,-124,a+62,-96);x.closePath();x.fill();x.strokeStyle=d;x.lineWidth=1.6;x.beginPath();x.moveTo(a+39,-142);x.lineTo(a+39,-150);x.stroke();
  [a-16,a+82].forEach(function(q){x.fillStyle=m;x.fillRect(q,-158,11,190);x.fillStyle=k("#c9b48e",.34);x.fillRect(q-3,-142,17,4);x.fillRect(q-3,-108,17,4);x.fillStyle=d;x.beginPath();x.moveTo(q-1,-158);x.lineTo(q+5.5,-180);x.lineTo(q+12,-158);x.fill()});
  for(var j=0;j<4;j++){x.fillStyle=aan>0?meng(w,"#f0b160",aan*.8):w;x.beginPath();x.moveTo(a+8+j*17,-58);x.lineTo(a+8+j*17,-74);x.quadraticCurveTo(a+13+j*17,-84,a+18+j*17,-74);x.lineTo(a+18+j*17,-58);x.fill()}}
 rij(0,33,66,104,.62,.2,100,true);if(c.moskee){var mo=sch*.22,ms=620;for(i=Math.floor((mo-130)/ms);i<=(mo+W+40)/ms;i++)moskee(i*ms+214-mo)}bomen(0,70,74,.46,.28,300);rij(0,54,40,80,.34,.36,200,false);bomen(4,104,62,.16,.5,400);
 /* stroomdraden */
 if(c.draad){var off=sch*.5,st=210;x.strokeStyle=k("#4a3428",.22);for(i=Math.floor(off/st)-1;i<=(off+W)/st+1;i++){a=i*st-off+36;x.lineWidth=3;x.beginPath();x.moveTo(a,20);x.lineTo(a,-122);x.moveTo(a-11,-114);x.lineTo(a+11,-114);x.stroke();x.lineWidth=.9;[-9,0,9].forEach(function(q,j){x.beginPath();x.moveTo(a+q,-115);x.quadraticCurveTo(a+q+st/2,-94+j*5,a+q+st,-115);x.stroke()})}}
 x.restore()}
/* staat het beeld stil, dan tekenen we één keer en hergebruiken dat; zo blijft de film licht op een eenvoudige telefoon */
var vorig="",klaar="",blad=null;
window.HE_STAD=function(x,y,o){o=o||{};var m=x.getTransform?x.getTransform():null,q=m?Math.min(3,Math.max(.5,Math.abs(m.a))):1,sl=[o.stad||NU||(NU=keuze()),q.toFixed(3),o.s||1,Math.round((o.schuif||0)*20),(o.tint||[]).join(),o.licht||0,o.zaad||0].join("|");
 if(m&&sl===vorig){if(sl!==klaar){blad=blad||document.createElement("canvas");blad.width=Math.ceil(480*q);blad.height=Math.ceil(420*q);var b=blad.getContext("2d");b.setTransform(q,0,0,q,60*q,340*q);schets(b,0,o);klaar=sl}x.drawImage(blad,-60,y-340,blad.width/q,blad.height/q);return}
 vorig=sl;schets(x,y,o)};
/* een strand in West-Afrika: zee, branding, geverfde boten en palmen. h: horizon, z: begin van het zand */
window.HE_STRAND=function(x,h,z,t,sch){sch=sch||0;var g=x.createLinearGradient(0,h,0,z),i,a;g.addColorStop(0,"#7fa9ab");g.addColorStop(.6,"#5b9298");g.addColorStop(1,"#8fb9b0");x.fillStyle=g;x.fillRect(-120,h,600,z-h+12);
 x.fillStyle="rgba(255,246,222,.35)";for(i=0;i<22;i++){a=((i*53-sch*.1+Math.sin(t*.6+i)*5)%520+520)%520-90;x.fillRect(a,h+3+rnd(i)*(z-h-12),10+rnd(i+4)*24,1.2)}
 for(i=0;i<3;i++){a=((i*270+70-sch*.16)%810+810)%810-160;var b=h+13+i%2*9+Math.sin(t*.9+i*2)*1.2,k=[["#b5533c","#e0a019"],["#2f5661","#efe3cc"],["#4f7a4a","#d9482b"]][i];x.fillStyle=k[0];x.beginPath();x.moveTo(a-34,b-9);x.quadraticCurveTo(a,b+3,a+38,b-12);x.quadraticCurveTo(a+26,b+9,a+4,b+9);x.quadraticCurveTo(a-24,b+8,a-34,b-9);x.fill();x.strokeStyle=k[1];x.lineWidth=2;x.beginPath();x.moveTo(a-28,b-3);x.quadraticCurveTo(a,b+6,a+32,b-5);x.stroke()}
 g=x.createLinearGradient(0,z,0,680);g.addColorStop(0,"#e6c692");g.addColorStop(.3,"#d3a873");g.addColorStop(1,"#8f6444");x.fillStyle=g;x.beginPath();x.moveTo(-120,900);x.lineTo(-120,z);for(i=-120;i<=480;i+=10)x.lineTo(i,z+Math.sin((i+sch*.5)*.02+t*.5)*3);x.lineTo(480,900);x.closePath();x.fill();
 x.strokeStyle="rgba(255,252,240,.85)";x.lineWidth=2.6;x.beginPath();for(i=-120;i<=480;i+=10){a=z-1+Math.sin((i+sch*.5)*.02+t*.5)*3+Math.sin(i*.11+t)*.8;i>-120?x.lineTo(i,a):x.moveTo(i,a)}x.stroke();
 for(i=0;i<4;i++){a=((i*230+18-sch*.5)%920+920)%920-200;var ph=118+rnd(i+2)*46,q=(rnd(i)<.5?-1:1)*(16+rnd(i+6)*14),yb=z+8;x.strokeStyle="#7a5a3c";x.lineCap="round";x.lineWidth=5;x.beginPath();x.moveTo(a,yb);x.quadraticCurveTo(a+q*.1,yb-ph*.6,a+q,yb-ph);x.stroke();for(var j=0;j<10;j++){var u=-Math.PI*1.14+j*Math.PI*1.28/9+Math.sin(t*.8+j+i)*.04,l=44+rnd(i*9+j)*10,ex=a+q+Math.cos(u)*l,ey=yb-ph+Math.sin(u)*l*.6+l*.3;x.fillStyle=j%2?"#5f7448":"#73875a";x.beginPath();x.moveTo(a+q,yb-ph);x.quadraticCurveTo(a+q+Math.cos(u)*l*.6,yb-ph+Math.sin(u)*l*.75-6,ex,ey);x.quadraticCurveTo(a+q+Math.cos(u)*l*.5,yb-ph+Math.sin(u)*l*.45+4,a+q,yb-ph);x.fill()}}};
window.HE_STAD.kies=function(s){NU=P[s]?s:"stad"};window.HE_STAD.nu=function(){return NU||(NU=keuze())};window.HE_STAD.lijst=Object.keys(P);
})();
