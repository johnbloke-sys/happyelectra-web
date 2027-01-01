/* "Wat doen wij?", rustige versie voor volwassenen (0.335, John 23-12: bezoeker kiest de stijl). Zelfde zinnen en tijden als de filmavond. */
(function(){
"use strict";
var W=360,H=640,TAU=Math.PI*2,PI=Math.PI,sin=Math.sin,cos=Math.cos,max=Math.max,min=Math.min,abs=Math.abs;
var x=document.createElement("canvas").getContext("2d"),cv2=document.createElement("canvas"),x2=cv2.getContext("2d");
var K=["#7f9a5b","#cf8a4a","#b5533c","#d9b25a","#5f94a6"];
var kl=function(u){return u<0?0:u>1?1:u},ease=function(u){u=kl(u);return u*u*u*(u*(u*6-15)+10)},mix=function(a,b,u){return a+(b-a)*u},deel=function(t,a,b){return ease((t-a)/(b-a))},rnd=function(i){var s=sin(i*127.1+311.7)*43758.5453;return s-Math.floor(s)};
var hex=function(h){return[1,3,5].map(function(i){return parseInt(h.substr(i,2),16)})},kleur=function(a,b,u,al){a=hex(a);b=hex(b);u=kl(u);var r=a.map(function(v,i){return Math.round(mix(v,b[i],u))}).join(",");return al==null?"rgb("+r+")":"rgba("+r+","+al+")"};
function rood(cx,cy,r,st){var g=x.createRadialGradient(cx,cy,0,cx,cy,r);st.forEach(function(q){g.addColorStop(q[0],q[1])});return g}
function lijnv(y1,y2,st){var g=x.createLinearGradient(0,y1,0,y2);st.forEach(function(q){g.addColorStop(q[0],q[1])});return g}
function vul(f){x.fillStyle=f;x.fillRect(-120,-420,W+240,H+560)}
function ci(a,b,r,f){x.beginPath();x.arc(a,b,max(0,r),0,TAU);x.fillStyle=f;x.fill()}
function el(a,b,rx,ry,f,rot){x.beginPath();x.ellipse(a,b,max(0,rx),max(0,ry),rot||0,0,TAU);x.fillStyle=f;x.fill()}
function om(a,b,s,rot,fn){x.save();x.translate(a,b);if(rot)x.rotate(rot);if(s!==1)x.scale(s,s);fn();x.restore()}
/* bol vel om cirkels: daar maken we armen, benen en kleding mee */
function vel(c){var p=[];c.forEach(function(q){for(var i=0;i<14;i++){var h=i/14*TAU;p.push([q[0]+cos(h)*q[2],q[1]+sin(h)*q[2]])}});p.sort(function(a,b){return a[0]-b[0]||a[1]-b[1]});var kr=function(o,a,b){return(a[0]-o[0])*(b[1]-o[1])-(a[1]-o[1])*(b[0]-o[0])},l=[],u=[],i;for(i=0;i<p.length;i++){while(l.length>1&&kr(l[l.length-2],l[l.length-1],p[i])<=0)l.pop();l.push(p[i])}for(i=p.length-1;i>=0;i--){while(u.length>1&&kr(u[u.length-2],u[u.length-1],p[i])<=0)u.pop();u.push(p[i])}l.pop();u.pop();return l.concat(u)}
function V(c,f){var p=vel(c);x.beginPath();p.forEach(function(q,i){i?x.lineTo(q[0],q[1]):x.moveTo(q[0],q[1])});x.closePath();x.fillStyle=f;x.fill()}

/* ---- een mens van opzij, in centimeters, met de gang van een echte loper ---- */
var REN={h:[32,24,8,-10,-22,-14,12,36,46,42],k:[14,34,34,22,14,52,98,104,66,24],e:[2,8,14,4,-24,-30,-16,-6,0,4]},LOOP={h:[24,20,12,3,-7,-13,-4,14,25,27],k:[4,14,13,7,5,17,46,60,36,8],e:[4,-4,2,8,8,-14,-10,0,4,6]};
function uit(r,p){p=((p%1)+1)%1*10;var i=Math.floor(p),u=p-i,a=r[(i+9)%10],b=r[i],c=r[(i+1)%10],d=r[(i+2)%10];return b+.5*u*(c-a+u*(2*a-5*b+4*c-d+u*(3*(b-c)+d-a)))}
var gr=PI/180;
function been(hx1,hy,h,k,e){h*=gr;k*=gr;var kx=hx1+sin(h)*43,ky=hy+cos(h)*43,a=h-k,ex=kx+sin(a)*41,ey=ky+cos(a)*41,f=a+PI/2-e*gr*-1+0;f=a+PI/2+e*gr;return{k:[kx,ky],e:[ex,ey],t:[ex+sin(f)*17,ey+cos(f)*17],h:[ex-sin(f)*5,ey-cos(f)*5]}}
function gang(r,p){var a=been(0,0,uit(r.h,p),uit(r.k,p),uit(r.e,p)),b=been(0,0,uit(r.h,p+.5),uit(r.k,p+.5),uit(r.e,p+.5));return[a,b,max(a.t[1],a.h[1],b.t[1],b.h[1])+3]}
/* 0.346 (John 23-12): een echte hand met vier vingers en een duim; geldt overal waar mens() tekent */
function hand(a,b,h,f){var s=sin(h),c=cos(h),P=function(l,z){return[a+s*l+c*z,b+c*l-s*z]};V([P(0,0).concat(2.9),P(6.5,-1.3).concat(3.1),P(6.5,1.5).concat(3.1)],f);[-3.1,-1,1.1,3.1].forEach(function(z,i){V([P(8,z).concat(1.45),P([14.6,16.4,16.2,14.4][i],z*1.32).concat(1.15)],f)});V([P(3,2.4).concat(1.8),P(9.6,7.4).concat(1.25)],f)}
function mens(o){ /* o: hoek-houding; tekent met de voeten op y=0, kijkt naar rechts */
 var hy=o.hy,l=(o.leun||0)*gr,sx=sin(l)*50,sy=hy-cos(l)*50,H1=o.huid,S=o.shirt,B1=o.broek,B2=o.broek2||B1;
 var arm=function(a,e,f,fs){a*=gr;e*=gr;var ax=sx+sin(l)*-4,ay=sy+4,bx=ax+sin(a)*29,by=ay+cos(a)*29,cx=bx+sin(a+e)*25,cy=by+cos(a+e)*25;V([[ax,ay,5.4],[bx,by,3.9]],o.mouw?fs:f);V([[bx,by,3.9],[cx,cy,2.7]],f);hand(cx,cy,a+e+.18,f);return[cx,cy]};
 var bn=function(q,f,sk){V([[0,hy,9.6],[q.k[0],q.k[1],6.2]],f);V([[q.k[0],q.k[1],6.1],[q.k[0]*.62+q.e[0]*.38-1.6,q.k[1]*.62+q.e[1]*.38,5.6],[q.e[0],q.e[1],3.3]],o.kort?sk:f);V([[q.h[0],q.h[1],3.6],[q.e[0],q.e[1],3.4],[q.t[0],q.t[1],2.5]],o.schoen||"#e9ddc8")};
 arm(o.a2[0],o.a2[1],o.huid2||H1,o.shirt2||S);bn(o.b2,B2,o.huid2||H1);if(!o.rok)bn(o.b1,B1,H1);else{bn(o.b1,H1,H1);var q=o.b1,r=o.b2;V([[0,hy-3,10.5],[q.k[0],q.k[1],8],[r.k[0],r.k[1],8],[mix(q.k[0],q.e[0],.55),mix(q.k[1],q.e[1],.55),7],[mix(r.k[0],r.e[0],.55),mix(r.k[1],r.e[1],.55),7]],o.rok)}
 V([[0,hy-2,10.2],[sx*.5,hy-26*cos(l),9.6],[sx,sy+7,11]],S);V([[sx,sy+5,5],[sx+sin(l)*8+1,sy-6,4.6]],H1);
 var hd=(o.kop||0)*gr+l*.6;om(sx+sin(l)*14+2,sy-16,1,hd,function(){
  if(o.haar==="vlecht"){V([[-6,-6,5],[-13,6+(o.zw||0),3.4],[-16,20+(o.zw||0)*2,1.8]],(o.haark||"#17131a"))}
  if(o.haar==="knot")ci(-9,-10,5.2,(o.haark||"#17131a"));
  V([[0,-3,9.6],[1.6,3,7.6],[4,8,3.6]],H1);V([[8.6,1,1.6],[11,3.4,1.1]],H1);
  if(o.haar==="doek"){V([[-1.5,-6,10.4],[-9,-8,6.6]],o.doek);V([[-12,-9,4.6],[-14,-4,3]],o.doek2||o.doek)}else if(o.haar==="grijs"){V([[-2,-6,9.7],[-6,-2,6.6]],"#a8a29b")}else V([[-1.8,-6,9.9],[-6.4,-1.6,6.4]],(o.haark||"#17131a"))});
 return arm(o.a1[0],o.a1[1],H1,S)}
function loper(a,b,s,p,ren,o,licht){var r=ren?REN:LOOP,g=gang(r,p),vl=ren?max(0,sin((p*2-.18)*TAU))*4.5:0,z=ren?1:.55,q=cos(p*TAU);
 o=Object.assign({hy:-g[2]-vl,b1:g[0],b2:g[1],leun:ren?9:3,a1:ren?[-14-q*36,84+q*14]:[-2-q*20,14-q*8],a2:ren?[-14+q*36,84-q*14]:[-2+q*20,14+q*8],zw:sin(p*TAU*2+.6)*2.4},o);
 [o.b1,o.b2].forEach(function(e){["k","e","t","h"].forEach(function(n){e[n][1]+=o.hy})});
 om(a,b,s,0,function(){if(licht){x.save();x.translate(licht[0],licht[1]);var w=Object.assign({},o);["huid","huid2","shirt","shirt2","broek","broek2","rok","schoen","doek","doek2"].forEach(function(n){if(w[n])w[n]=licht[2]});mens(w);x.restore()}mens(o)})}

/* ---- dunne ring: de kern van de app ---- */
function ring(a,b,r,v,o){o=o||{};for(var i=0;i<5;i++){var a0=-PI/2+i*TAU/5+.07+(o.rot||0),a1=a0+TAU/5-.14;x.lineCap="round";x.lineWidth=o.d||3;x.beginPath();x.arc(a,b,r,a0,a1);x.strokeStyle=o.leeg||"rgba(255,244,222,.22)";x.stroke();if(v[i]>0){x.beginPath();x.arc(a,b,r,a0,mix(a0,a1,min(1,v[i])));x.strokeStyle=o.k?o.k:K[i];x.stroke()}}}
function maan(a,b,r,f,k){ci(a,b,r,"rgba(190,196,220,.10)");if(f<.02||f>.98)return;var l=f<.5,c=cos(f*TAU);x.beginPath();x.arc(a,b,r,-PI/2,PI/2,!l);x.ellipse(a,b,abs(c)*r,r,0,PI/2,-PI/2,l?c>0:c<=0);x.fillStyle=k||"#efe6cf";x.fill()}
function rug(y,h,k,f,ph,y2){x.beginPath();x.moveTo(-80,H+80);for(var i=-80;i<=W+80;i+=6)x.lineTo(i,y-h*(.55*sin(i*f+ph)+.3*sin(i*f*2.7+ph*1.7)+.12*sin(i*f*6.1+ph*3)));x.lineTo(W+80,H+80);x.closePath();x.fillStyle=k;x.fill()}
function rugY(i,y,h,f,ph){return y-h*(.55*sin(i*f+ph)+.3*sin(i*f*2.7+ph*1.7)+.12*sin(i*f*6.1+ph*3))}
function acacia(a,b,s,k,t){om(a,b,s,0,function(){V([[0,0,4],[2,-40,2.6]],k);V([[2,-38,2.4],[-26,-72,1.3]],k);V([[2,-38,2.4],[24,-76,1.3]],k);V([[2,-40,2],[4,-78,1.2]],k);for(var i=0;i<26;i++){var u=i/25*2-1;el(u*52+rnd(i)*8,-80-sqrt1(u)*15+rnd(i+9)*9+sin(t*.8+i)*.5,13+rnd(i+3)*7,6+rnd(i+5)*3,k)}})}
function sqrt1(u){return Math.sqrt(max(0,1-u*u))}

function zit(a,b,s,fl,o,t,i){var ad=sin(t*.9+i*1.7),hy=-47,bn=function(k,e){return{k:[k[0],k[1]],e:[e[0],e[1]],t:[e[0]+15,e[1]+3],h:[e[0]-4,e[1]+3]}};
 o=Object.assign({hy:hy,b1:bn([42,-46],[40,-6]),b2:bn([38,-50],[52,-6]),leun:(o.lean||4)+ad*.8,a1:[(o.arm||34)+ad*2,o.elb||52],a2:[30,62],kop:(o.hoofd||2)+sin(t*.6+i*2.2)*3},o);
 om(a,b,s,0,function(){if(fl)x.scale(-1,1);x.fillStyle="#1a1414";x.beginPath();x.roundRect(-16,-38,34,8,2);x.fill();x.fillRect(-13,-32,4,32);x.fillRect(11,-32,4,32);x.save();x.translate(1.7,-.8);var w=Object.assign({},o);["huid","huid2","shirt","shirt2","broek","broek2","rok","schoen","doek","doek2"].forEach(function(n){if(w[n])w[n]="#f0a85c"});w.arml=1;mens(w);x.restore();mens(o)})}
function schim(a,b,s,z,fn){x.save();x.translate(a,b+1);x.transform(1,0,mix(-1.5,-.12,z),mix(-.32,-.10,z),0,0);x.globalAlpha=.30;fn();x.restore()}
function donk(o){var n,r={};for(n in o)r[n]=/^#/.test(o[n])?"#2a1610":o[n];return r}
function licht2(o,z){return Object.assign(donk(o),["huid","huid2","shirt","shirt2","broek","broek2","rok","schoen","doek","doek2"].reduce(function(r,n){if(o[n])r[n]="#ffe3ad";return r},{}))}
/* staan en lopen lopen in elkaar over; arm: [bovenarm, onderarm, hoeveel] */
function staploper(a,b,s,ph,w,fl,o,x1){x1=x1||{};var g=[0,.5].map(function(d){var p=ph+d;return been(0,0,uit(LOOP.h,p)*w+(1-w)*(d?-3:4),uit(LOOP.k,p)*w+(1-w)*3,uit(LOOP.e,p)*w)}),z=max(g[0].t[1],g[0].h[1],g[1].t[1],g[1].h[1])+3,q=cos(ph*TAU)*w,ar=function(b0,e0,v){return v?[mix(b0,v[0],v[2]),mix(e0,v[1],v[2])]:[b0,e0]};
 o=Object.assign({hy:-z,b1:g[0],b2:g[1],leun:3*w+(x1.leun||0),kop:x1.kop||0,a1:ar(-2-q*21,12-q*8,x1.a1),a2:ar(-2+q*21,12+q*8,x1.a2)},o);["k","e","t","h"].forEach(function(n){o.b1[n][1]-=z;o.b2[n][1]-=z});
 var f=function(k){om(0,0,s,0,function(){if(fl)x.scale(-1,1);mens(k)})};
 schim(a,b,s,ZN,function(){f(donk(o))});x.save();x.translate(a,b);x.save();x.translate(1.5,-1.1);f(licht2(o));x.restore();f(o);if(x1.ding)om(0,0,s,0,function(){if(fl)x.scale(-1,1);x1.ding(o)});x.restore()}
var ZN=0;
function wasser(a,b,s,fl,o,t,i){var u=sin(t*3.1+i*1.4),v=sin(t*3.1+i*1.4+.5),bn=function(k,e){return{k:k,e:e,t:[e[0]+15,e[1]+3],h:[e[0]-4,e[1]+3]}};
 o=Object.assign({hy:-30,b1:bn([30,-50],[36,-6]),b2:bn([26,-54],[46,-6]),leun:26+u*3,a1:[52+u*9,8+u*6],a2:[50-v*9,10-v*6],kop:12},o);
 var f=function(k){om(0,0,s,0,function(){if(fl)x.scale(-1,1);x.fillStyle="#3a261c";if(k===o){x.beginPath();x.roundRect(-15,-22,30,7,2);x.fill();x.fillRect(-12,-17,4,17);x.fillRect(8,-17,4,17)}mens(k)})};
 schim(a,b,s,ZN,function(){f(donk(o))});x.save();x.translate(a,b);x.save();x.translate(1.5,-1.1);f(licht2(o));x.restore();f(o);
 om(0,0,s,0,function(){if(fl)x.scale(-1,1);el(62,-4,36,7,"rgba(42,22,16,.35)");x.fillStyle="#4d6f7a";x.beginPath();x.moveTo(30,-25);x.lineTo(94,-25);x.lineTo(86,-2);x.lineTo(38,-2);x.closePath();x.fill();el(62,-25,32,6,"#6d929b");el(62,-24.6,28,4.6,"#dfe8e2");for(var j=0;j<7;j++)ci(40+j*7,-26-abs(sin(t*2+j*2))*2,3+rnd(j)*2.4,"rgba(255,255,255,.75)");V([[56+u*8,-29,6],[72+u*6,-27,4.6]],i?"#b5533c":"#e3d6ba")});x.restore()}
function teil(a,b,s,k){om(a,b,s,0,function(){x.fillStyle=k||"#4d6f7a";x.beginPath();x.moveTo(-15,-11);x.lineTo(15,-11);x.lineTo(11,0);x.lineTo(-11,0);x.closePath();x.fill();el(0,-11,15,3,"#86a5ab")})}
function raam(a,b){x.fillStyle="#4a2f26";x.fillRect(a-3,b-3,38,44);x.fillStyle="#6d4a3a";x.fillRect(a,b,15,38);x.fillRect(a+17,b,15,38);x.strokeStyle="rgba(40,22,16,.45)";x.lineWidth=1.2;for(var i=1;i<6;i++){x.beginPath();x.moveTo(a,b+i*6.3);x.lineTo(a+32,b+i*6.3);x.stroke()}}

var GR=478,ZN=.35;
var AMA={huid:"#3d2419",shirt:"#a8482f",broek:"#3d2419",haar:"doek",doek:"#cf9a3e",doek2:"#b07f2c",rok:"#7c2f22",mouw:1,schoen:"#2a1a14"},
 KO={huid:"#4a2d1e",huid2:"#38210f",shirt:"#d9c9a8",shirt2:"#ae9f82",broek:"#2b3947",broek2:"#1f2a35",haar:"kort",schoen:"#efe3cc",mouw:1},
 NLD={huid:"#d9a883",huid2:"#b98a68",shirt:"#4d6f7a",shirt2:"#3a5660",broek:"#3a3f4a",broek2:"#2c3039",haar:"kort",haark:"#8a6a44",schoen:"#efe3cc",mouw:1},
 W1={huid:"#54331f",shirt:"#5f7d6b",broek:"#54331f",haar:"knot",rok:"#3d5548",mouw:1,schoen:"#2a1a14"},W2={huid:"#3b241b",shirt:"#c08b3e",broek:"#3b241b",haar:"doek",doek:"#7c2f22",doek2:"#5f2219",rok:"#8a5f28",mouw:1,schoen:"#2a1a14"};
var E=null; /* gegevens uit de film: zinnen, taal, versie */
function L(sc,n){return E.lijn(sc,n)}
function T(a,b){return E.T(a,b)}
function tekst(t,a,b,z,f,dik){x.font=(dik||700)+" "+z+"px system-ui,-apple-system,'Segoe UI',Roboto,sans-serif";x.textAlign="center";x.textBaseline="middle";x.fillStyle=f;x.fillText(t,a,b)}
function streep(fn,k,d,w){x.save();x.strokeStyle=k||"#fffaf0";x.lineWidth=w||1.8;x.setLineDash(d===0?[]:[6,5]);x.lineCap="round";x.lineJoin="round";x.beginPath();fn();x.stroke();x.restore()}
function lucht(z,warm){vul(lijnv(-60,440,[[0,kleur("#8aa0a4","#7fa3b4",z)],[.6,kleur("#e6c094","#cfdcd2",z)],[1,kleur(warm||"#f3cd92","#f0e2bf",z)]]))}
function grond(y,k1,k2){x.fillStyle=lijnv(y,680,[[0,k1||"#c08a60"],[.35,"#a87049"],[1,k2||"#5f3a29"]]);x.fillRect(-120,y,W+240,420)}
function muur(y,h){x.fillStyle="#b98a66";x.fillRect(-120,y-h,W+240,h);x.fillStyle="#a37354";x.fillRect(-120,y-h-4,W+240,7);x.fillStyle="rgba(80,42,26,.10)";for(var i=0;i<30;i++)x.fillRect(-40+i*16+rnd(i)*6,y-h+12+rnd(i+4)*(h-24),13,1.5)}
function rand(a){vul(rood(180,300,520,[[.45,"rgba(26,12,6,0)"],[1,"rgba(26,12,6,"+(a||.4)+")"]]))}
function pan1(cx,cy,w,h,sch,al,lijn){x.save();x.globalAlpha*=al==null?1:al;var p=function(){x.moveTo(cx-w/2,cy);x.lineTo(cx+w/2,cy);x.lineTo(cx+w/2+sch,cy-h);x.lineTo(cx-w/2+sch,cy-h);x.closePath()};if(lijn)streep(p);else{x.beginPath();p();x.fillStyle="#26344a";x.fill();x.strokeStyle="rgba(210,224,238,.5)";x.lineWidth=.9;for(var i=1;i<6;i++){x.beginPath();x.moveTo(cx-w/2+i*w/6,cy);x.lineTo(cx-w/2+sch+i*w/6,cy-h);x.stroke()}x.beginPath();x.moveTo(cx-w/2+sch/2,cy-h/2);x.lineTo(cx+w/2+sch/2,cy-h/2);x.stroke();x.fillStyle="rgba(255,236,200,.13)";x.beginPath();p();x.fill();x.strokeStyle="#c3c8c9";x.lineWidth=1.8;x.beginPath();p();x.stroke()}x.restore()}
function praat(l,t){return l&&l.e?deel(t,l.s-.1,l.s+.45)*(1-deel(t,l.e-.1,l.e+.5)):0}

/* ---- maan, en dan samen een zonnepaneel optillen ---- */
function sMaan(t){var l1=L(2,0),l2=L(2,1),l4=L(2,3),ov=deel(t,l4.s-1,l4.s+.35);
 if(ov<1){vul(lijnv(-60,480,[[0,"#0f1424"],[.6,"#1f2740"],[1,"#5a4350"]]));for(var i=0;i<110;i++){x.globalAlpha=(.25+.6*rnd(i+3))*(.8+.2*sin(t*1.1+i));ci(rnd(i)*W,rnd(i+50)*560-170,.5+rnd(i+7)*.9,"#f3ead6")}x.globalAlpha=1;
  var mx=252,my=142;vul(rood(mx,my,230,[[0,"rgba(239,230,207,.30)"],[1,"rgba(239,230,207,0)"]]));ci(mx,my,50,"#efe6cf");x.save();x.beginPath();x.arc(mx,my,50,0,TAU);x.clip();[[-16,-14,15],[12,-22,9],[16,10,17],[-14,20,11],[-32,6,8]].forEach(function(q){ci(mx+q[0],my+q[1],q[2],"rgba(150,140,125,.20)")});ci(mx+16,my+14,62,"rgba(20,24,44,.0)");x.restore();
  var u=kl((t-l1.s+.5)/4),P=function(v){return[mix(46,mx-38,v)+sin(v*PI)*-18,mix(440,my+30,v)-sin(v*PI)*40]},e=1-Math.pow(1-u,1.7);if(u>0){for(i=0;i<46;i++){var v=e*(i/46),a=P(v),b=P(e*((i+1)/46));x.strokeStyle="rgba(255,214,150,"+Math.pow(i/46,2.2)*.9*(1-deel(t,l2.s,l2.e+.8)*.7)+")";x.lineWidth=.6+i/46*2.2;x.lineCap="round";x.beginPath();x.moveTo(a[0],a[1]);x.lineTo(b[0],b[1]);x.stroke()}a=P(e);if(u<1){vul(rood(a[0],a[1],26,[[0,"rgba(255,232,190,.9)"],[1,"rgba(255,200,120,0)"]]));ci(a[0],a[1],2.6,"#fff6e3")}}
  var d=deel(t,l2.s-.1,l2.s+.9);if(d>0)streep(function(){x.arc(mx,my,61,-PI/2,-PI/2+TAU*d)},"#fffaf0",0,2.2);
  rug(424,18,"#1b2036",.013,2);HE_STAD(x,456,{tint:["#171c30",.86],licht:1});x.fillStyle="#14182a";x.fillRect(-120,418,W+240,64);x.fillRect(-120,414,W+240,5);
  x.fillStyle=lijnv(GR-10,660,[[0,"#2b2430"],[1,"#110e16"]]);x.fillRect(-120,GR-10,W+240,420);vul(rood(150,GR+6,190,[[0,"rgba(255,186,98,.40)"],[1,"rgba(255,186,98,0)"]]));
  var p1=praat(l1,t),p3=praat(L(2,2),t),p2=praat(l2,t),B=Object.assign({},E.V==="nl"?NLD:KO,{schoen:"#2a1d18"});
  zit(84,GR+26,1.02,false,Object.assign({},B,{arm:mix(mix(34,40,p3),118,p1),elb:mix(52,8,p1),hoofd:mix(-6,-15,max(p1,.4))}),t,1);
  zit(196,GR+30,1.0,false,Object.assign({},AMA,{arm:mix(30,62,p2),elb:mix(56,46,p2),hoofd:-9}),t,0);
  x.fillStyle="#ffdf9e";x.beginPath();x.roundRect(146,GR+6,11,20,4);x.fill();x.fillStyle="#241a16";x.fillRect(144,GR+25,15,4);x.fillRect(146,GR+2,11,4)}
 if(ov>0){x.save();x.globalAlpha=ov;samen(t,l4);x.restore()}}
function samen(t,l4){var u=deel(t,l4.s-.2,l4.s+1.7),z=.12;ZN=z;lucht(z);var zy=mix(210,176,u);vul(rood(262,zy,330,[[0,"rgba(255,242,212,.95)"],[.28,"rgba(255,226,170,.38)"],[1,"rgba(255,226,170,0)"]]));ci(262,zy,30,"#fff7e4");
 HE_STAD(x,402);muur(GR-14,104);grond(GR-16);
 var a=mix(126,154,u),h=136-cos(a*gr)*29-cos((a+14)*gr)*28,s=.94,y=GR-s*(h+3);
 x.strokeStyle="#6a5a52";x.lineWidth=6;x.lineCap="round";[104,262].forEach(function(p){x.beginPath();x.moveTo(p,GR+4);x.lineTo(p,GR-s*188);x.stroke()});x.lineWidth=3;x.beginPath();x.moveTo(104,GR-s*120);x.lineTo(262,GR-s*120);x.stroke();
 var arm={a1:[a,14,1],a2:[a+6,10,1],kop:-9};staploper(128,GR+2,s,0,0,false,W1,Object.assign({},arm));staploper(236,GR+2,s,0,0,true,W2,Object.assign({},arm));
 pan1(182,y,236,30,10);
 staploper(66,GR+10,s,0,0,false,E.V==="nl"?NLD:KO,arm);staploper(300,GR+10,s,0,0,true,AMA,arm);rand(.36)}

/* ---- wassen, naaien, koken. Alleen koken is echt; de rest wordt een tekening ---- */
function trommel(a,b,t,al,lijn){x.save();x.globalAlpha*=al;x.translate(a,b);if(lijn){streep(function(){x.arc(0,-46,25,0,TAU);x.moveTo(16,-46);x.arc(0,-46,16,0,TAU);x.moveTo(-26,0);x.lineTo(-17,-28);x.moveTo(26,0);x.lineTo(17,-28);x.moveTo(-28,0);x.lineTo(28,0)})}else{x.strokeStyle="#5c6468";x.lineWidth=4.5;x.lineCap="round";[[-26,0,-15,-34],[26,0,15,-34],[-28,0,28,0]].forEach(function(q){x.beginPath();x.moveTo(q[0],q[1]);x.lineTo(q[2],q[3]);x.stroke()});ci(0,-46,26,"#2f5661");ci(0,-46,22,"#4d6f7a");ci(0,-46,16,"#cfdcd8");x.save();x.beginPath();x.arc(0,-46,15.4,0,TAU);x.clip();x.translate(0,-46);x.rotate(t*2.2);[["#b5533c",5,3],["#d9b25a",-6,2],["#5f7d6b",0,-7]].forEach(function(q){el(q[1],q[2],8,5,q[0],q[1])});x.restore();x.fillStyle="rgba(255,255,255,.35)";x.beginPath();x.ellipse(-6,-54,5,2.4,-.6,0,TAU);x.fill()}x.restore()}
function naaim(a,b,t,al,lijn){x.save();x.globalAlpha*=al;x.translate(a,b);var arm=function(){x.moveTo(-17,-46);x.lineTo(-17,-66);x.quadraticCurveTo(-17,-74,-9,-74);x.lineTo(13,-74);x.quadraticCurveTo(20,-74,20,-66);x.lineTo(20,-46)};if(lijn){streep(function(){arm();x.moveTo(-32,-45);x.lineTo(32,-45);x.moveTo(-26,-45);x.lineTo(-30,0);x.moveTo(26,-45);x.lineTo(30,0);x.moveTo(34,-62);x.arc(26,-62,8,0,TAU)})}else{x.strokeStyle="#3a261c";x.lineWidth=3.6;[[-26,-45,-30,0],[26,-45,30,0]].forEach(function(q){x.beginPath();x.moveTo(q[0],q[1]);x.lineTo(q[2],q[3]);x.stroke()});x.fillStyle="#6d4a38";x.fillRect(-33,-47,66,6);x.beginPath();x.moveTo(-20,-48);x.lineTo(-20,-68);x.quadraticCurveTo(-20,-76,-11,-76);x.lineTo(14,-76);x.quadraticCurveTo(22,-76,22,-68);x.lineTo(22,-48);x.lineTo(12,-48);x.lineTo(12,-64);x.lineTo(-12,-64);x.lineTo(-12,-56);x.lineTo(-20,-56);x.fillStyle="#1f2126";x.fill();ci(27,-62,8,"#8b8f8d");ci(27,-62,3,"#4a4e50");x.strokeStyle="#c3c8c9";x.lineWidth=1.4;x.beginPath();x.moveTo(-16,-56);x.lineTo(-16,-49+sin(t*16)*2.4);x.stroke();x.fillStyle="#b5533c";x.beginPath();x.moveTo(-33,-48);x.lineTo(2,-48);x.lineTo(-2,-46);x.lineTo(-34,-34+sin(t*1.5)*2);x.closePath();x.fill()}x.restore()}
function koker(a,b,t){x.save();x.translate(a,b);x.fillStyle="#6d4a38";x.fillRect(-30,-38,60,5);x.fillRect(-25,-34,4,34);x.fillRect(21,-34,4,34);x.fillStyle="#ece6da";x.beginPath();x.roundRect(-21,-66,42,28,7);x.fill();x.fillStyle="rgba(90,60,40,.16)";x.fillRect(6,-66,15,28);x.fillStyle="#26282e";x.beginPath();x.roundRect(-9,-52,18,9,2.5);x.fill();ci(-4,-47.500,1.7,"#a9c783");el(0,-66,21,4.6,"#c3c8c9");el(0,-66,17,3.4,"#c9773f");for(var i=0;i<4;i++){var q=(t*.32+i/4)%1;x.globalAlpha=sin(q*PI)*.30;el(sin(q*5+i*2)*6,-74-q*46,5+q*10,4+q*7,"#fff")}x.restore()}
function sDrie(t){var a=L(9,0),b=L(9,1),c=L(9,2),z=.62,d=deel(t,c.s+(c.e-c.s)*.42,c.s+(c.e-c.s)*.42+1.1),w=function(i){return deel(t,a.s-.5+i*.62,a.s+.2+i*.62)},g=GR;ZN=z;
 lucht(z);vul(rood(180,60,330,[[0,"rgba(255,246,222,.85)"],[1,"rgba(255,246,222,0)"]]));ci(180,60,24,"#fff7e4");HE_STAD(x,394,{tint:["#efe0c0",.12]});muur(g-14,112);grond(g-16);
 x.fillStyle="rgba(50,26,18,.26)";x.beginPath();x.moveTo(10,g-8);x.lineTo(350,g-8);x.lineTo(372,g+34);x.lineTo(-12,g+34);x.closePath();x.fill();
 x.fillStyle="#6d4a38";[14,126,236,342].forEach(function(p){x.fillRect(p,g-196,6,190)});x.fillStyle="#8b8f8d";x.fillRect(-4,g-204,370,10);x.fillStyle="#6d7271";for(var i=0;i<31;i++)x.fillRect(-2+i*12,g-203,3,8);
 [68,180].forEach(function(p,i){pan1(p,g-205,84,20,9,w(i)*(1-d));if(d>0)pan1(p,g-205,84,20,9,w(i)*d,1)});
 var s=.74,dm=function(i){return w(i)*mix(1,.30,d)};
 x.save();x.globalAlpha=dm(0);staploper(38,g+2,s,0,0,false,W1,{a1:[52+sin(t*1.4)*4,20,1],a2:[40,24,1],kop:10,leun:5});x.restore();trommel(88,g+2,t,w(0)*(1-d));if(d>0)trommel(88,g+2,t,w(0)*d,1);
 x.save();x.globalAlpha=dm(1);zit(150,g+4,s,false,Object.assign({},W2,{lean:12,arm:44+sin(t*5)*2,elb:34,hoofd:14,schoen:"#2a1d18"}),t,2);x.restore();naaim(202,g+4,t,w(1)*(1-d));if(d>0)naaim(202,g+4,t,w(1)*d,1);
 x.save();x.globalAlpha=w(2);staploper(262,g+2,s,0,0,false,AMA,{a1:[50+sin(t*2.2)*7,24+sin(t*2.2+1)*6,1],a2:[8,16,1],kop:9,leun:4,ding:null});koker(312,g+4,t);x.restore();
 var k=deel(t,c.s+.1,c.s+1);if(k>0){streep(function(){x.arc(296,g-86,60,-PI/2,-PI/2+TAU*k)},"#fffaf0",0,2.2);x.save();x.globalAlpha=k;ci(338,g-128,13,"#5f7d45");streep(function(){x.moveTo(332,g-128);x.lineTo(336.500,g-123);x.lineTo(345,g-133)},"#fffaf0",0,3);x.restore()}
 if(!E.zonderLabels&&d>0){x.save();x.globalAlpha=d;x.fillStyle="rgba(28,22,20,.62)";[68,180].forEach(function(p){x.beginPath();x.roundRect(p-36,g-258,72,24,12);x.fill()});[68,180].forEach(function(p){tekst(T("ontwerp","design"),p,g-245.500,14,"#fffaf0")});x.restore()}
 rand(.34)}

/* ---- een taak: het bedrag staat er eerst ---- */
function sTaak(t){var q=L(4,0),a=L(4,1),z=.3,k=E.V==="k",u=deel(t,(k?q.s:a.s)-.7,(k?q.s:a.s)+.4),be=k?0:deel(t,a.s,a.s+.8);ZN=z;lucht(z);vul(rood(90,170,320,[[0,"rgba(255,242,212,.9)"],[.3,"rgba(255,226,170,.35)"],[1,"rgba(255,226,170,0)"]]));ci(90,170,28,"#fff7e4");HE_STRAND(x,388,GR-22,t);
 staploper(92,GR+16,1.3,0,0,false,KO,{a1:[mix(20,40,u),mix(40,76,u),1],a2:[mix(8,34,u),mix(20,72,u),1],kop:mix(2,13,u),ding:function(o){if(u<.4)return;var l=(o.leun||0)*gr,sx=sin(l)*50,sy=o.hy-cos(l)*50,p=o.a1[0]*gr,e=o.a1[1]*gr;om(sx-sin(l)*4+sin(p)*29+sin(p+e)*32,sy+4+cos(p)*29+cos(p+e)*32,1,.25,function(){x.fillStyle="#15161c";x.beginPath();x.roundRect(-3,-13,5,24,1.6);x.fill();x.fillStyle="rgba(255,240,205,.9)";x.fillRect(-3.400,-11,1.2,20)})}});
 if(u>0)om(246,mix(330,262,u),mix(.7,1,u),.015,function(){x.globalAlpha*=u;x.fillStyle="rgba(20,10,6,.3)";x.beginPath();x.roundRect(-73,-137,158,290,22);x.fill();x.fillStyle="#15161c";x.beginPath();x.roundRect(-79,-146,158,290,21);x.fill();x.fillStyle="#f6f0e2";x.beginPath();x.roundRect(-72,-139,144,276,15);x.fill();tekst(T("Taak","Task"),0,-112,18,"#2b3947",800);x.fillStyle="#d8cdb6";x.fillRect(-54,-94,108,1.4);
  x.fillStyle=kleur("#efe6d2","#f0d9a2",be);x.beginPath();x.roundRect(-58,-80,116,58,11);x.fill();if(be>0){x.save();x.globalAlpha*=be;streep(function(){x.roundRect(-58,-80,116,58,11)},"#b07f2c",0,2.2);ci(-36,-51,11,"#cf9a3e");ci(-36,-51,7.5,"#e6bd6a");(function(m){var z=12;for(;z>7.5;z-=.5){x.font="800 "+z+"px system-ui,-apple-system,'Segoe UI',Roboto,sans-serif";if(x.measureText(m).width<74)break}tekst(m,17,-51,z,"#5a3d10",800)})(T("bedrag vooraf","amount first"));x.restore()}else tekst("?",0,-50,30,"#a08a60",800);
  for(var i=0;i<3;i++){var v=k?0:deel(t,a.s+1.1+i*.5,a.s+1.6+i*.5);x.strokeStyle=v>.5?"#5f7d45":"#b9ad96";x.lineWidth=2;x.beginPath();x.arc(-46,6+i*36,9,0,TAU);x.stroke();if(v>0)streep(function(){x.moveTo(-50,6+i*36);x.lineTo(mix(-50,-47,min(1,v*2)),mix(6,10,min(1,v*2))+i*36);if(v>.5)x.lineTo(mix(-47,-40,v*2-1),mix(10,1,v*2-1)+i*36)},"#5f7d45",0,2.6);x.fillStyle="#d8cdb6";x.beginPath();x.roundRect(-28,1+i*36,[78,62,70][i],9,4);x.fill()}});rand(.36)}

/* ---- vanuit Nederland: meedenken, meelopen, geven ---- */
function sDoen(t){var a=L(4,1),d=(a.e-a.s)/3,rij=function(i){return deel(t,a.s-.3+i*d*.95,a.s+.5+i*d*.95)};vul("#1d2530");
 [[-60,212,"#cfd9d6","#9fb3b2"],[158,150,"#f1d3a0","#dca873"],[314,160,"#d8a27c","#a9694c"]].forEach(function(q,i){var u=mix(.16,1,i===0&&t<a.s-.3?0:rij(i));x.save();x.beginPath();x.rect(-120,i?q[0]:-420,W+240,i?q[1]:q[1]+360);x.clip();vul(lijnv(q[0],q[0]+q[1],[[0,q[2]],[1,q[3]]]));var y=q[0]+q[1]-16;
  if(i===0){x.fillStyle="#7d8f90";x.fillRect(-120,y-2,W+240,60);x.fillStyle="rgba(255,255,255,.35)";x.fillRect(26,y-92,58,52);x.strokeStyle="#f4f1e8";x.lineWidth=3;x.strokeRect(26,y-92,58,52);x.beginPath();x.moveTo(55,y-92);x.lineTo(55,y-40);x.stroke();zit(142,y+2,.8,false,Object.assign({},NLD,{arm:52+sin(t*2)*4,elb:36,hoofd:12,lean:9}),t,0);zit(290,y+2,.8,true,Object.assign({},W1,{arm:48,elb:40+sin(t*1.7)*4,hoofd:12,lean:9,schoen:"#2a1d18"}),t,1);x.fillStyle="#6d4a38";x.fillRect(172,y-54,88,6);x.fillRect(180,y-50,5,52);x.fillRect(247,y-50,5,52);x.fillStyle="#fbf7ea";x.beginPath();x.moveTo(188,y-55);x.lineTo(244,y-55);x.lineTo(238,y-61);x.lineTo(194,y-61);x.closePath();x.fill();var v=rij(0);if(v>0)om(218,y-100,.92,0,function(){x.globalAlpha*=v;streep(function(){x.arc(0,0,15,0,TAU);x.moveTo(-12,24);x.lineTo(-7,13);x.moveTo(12,24);x.lineTo(7,13);x.moveTo(-28,-24);x.lineTo(14,-24);x.lineTo(20,-34);x.lineTo(-22,-34);x.closePath()},"#23313d",[4,4],1.8)})}
  if(i===1){rug(y-8,14,"#c4966a",.013,2);x.fillStyle="#a87049";x.fillRect(-120,y-4,W+240,60);acacia(326,y,.7,"#8a6550",t);[[150,0,NLD],[228,.35,{huid:"#3b241b",huid2:"#2b1914",shirt:"#b5533c",shirt2:"#8e3f2d",broek:"#26303a",broek2:"#1b232b",kort:1,haar:"vlecht"}]].forEach(function(p){loper(p[0],y+8,.7,t*1.38+p[1],true,Object.assign({},p[2],{kort:1}),[1.4,-1,"#ffe3ad"])})}
  if(i===2){x.fillStyle="#7d4c36";x.fillRect(-120,y-2,W+240,80);var g=deel(t,a.s+d*2,a.s+d*2+1);staploper(158,y+6,.78,0,0,false,NLD,{a1:[mix(20,66,g),mix(20,16,g),1],a2:[mix(8,58,g),22,1],kop:5});staploper(268,y+6,.78,0,0,true,AMA,{a1:[mix(20,66,g),mix(20,16,g),1],a2:[mix(8,58,g),22,1],kop:5});vul(rood(213,y-84,46,[[0,"rgba(255,232,180,"+.8*g+")"],[1,"rgba(255,232,180,0)"]]));ci(213,y-84,6*g,"#fff3d6")}
  x.fillStyle="rgba(24,30,38,"+(1-u)*.82+")";x.fillRect(-120,-420,W+240,1200);x.restore();
  if(!E.zonderLabels&&u>.3){x.save();x.globalAlpha=(u-.16)/.84;var n=[T("Meedenken","Think along"),T("Meelopen","Run along"),T("Geven","Give")][i],yy=[24,180,336][i];x.font="800 17px system-ui,-apple-system,'Segoe UI',Roboto,sans-serif";var w=x.measureText(n).width+24;x.fillStyle="rgba(28,22,20,.66)";x.beginPath();x.roundRect(14,yy-15,w,30,15);x.fill();tekst(n,14+w/2,yy+1,17,"#fffaf0",800);x.restore()}});
 x.fillStyle="#1d2530";x.fillRect(-120,152,W+240,6);x.fillRect(-120,308,W+240,6);x.fillStyle=lijnv(474,640,[[0,"#7d4c36"],[1,"#4a2c20"]]);x.fillRect(-120,474,W+240,260)}

/* ---- een gift gaat één kant op ---- */
function sGift(t){var a=L(5,0),b=L(5,1),u=deel(t,a.s-.4,a.e),w=deel(t,b.s,b.s+1.6);vul(lijnv(-60,470,[[0,"#1a2238"],[.6,"#38415c"],[1,kleur("#6a5a62","#c98a5a",w)]]));for(var i=0;i<60;i++){x.globalAlpha=.2+.5*rnd(i+3);ci(rnd(i)*W,rnd(i+50)*400-120,.5+rnd(i+7)*.8,"#f3ead6")}x.globalAlpha=1;
 rug(430,16,"#262c40",.012,1);x.fillStyle=lijnv(GR-14,660,[[0,"#3a3440"],[1,"#17131b"]]);x.fillRect(-120,GR-14,W+240,420);vul(rood(268,GR-30,170,[[0,"rgba(255,190,104,"+.62*w+")"],[1,"rgba(255,190,104,0)"]]));
 [[-24,54,96],[30,46,112]].forEach(function(q){x.fillStyle="#2f3a4c";x.fillRect(q[0],GR-12-q[2],q[1],q[2]);x.beginPath();x.moveTo(q[0]-3,GR-12-q[2]);x.lineTo(q[0]+q[1]/2,GR-44-q[2]);x.lineTo(q[0]+q[1]+3,GR-12-q[2]);x.closePath();x.fillStyle="#222b3a";x.fill();x.fillStyle="#e8c27e";x.fillRect(q[0]+q[1]/2-8,GR-q[2]+8,15,20);x.fillStyle="#2f3a4c";x.fillRect(q[0]+q[1]/2-1,GR-q[2]+8,1.6,20)});
 x.fillStyle=kleur("#4a3a3e","#b5704f",w);x.fillRect(236,GR-98,92,86);x.beginPath();x.moveTo(224,GR-96);x.lineTo(340,GR-96);x.lineTo(332,GR-122);x.lineTo(234,GR-122);x.closePath();x.fillStyle=kleur("#33282e","#7a4437",w);x.fill();x.fillStyle=kleur("#2a2229","#f3c06e",w);x.fillRect(250,GR-78,22,24);x.fillRect(290,GR-72,24,60);pan1(284,GR-102,56,14,5);
 staploper(100,GR+16,.98,0,0,false,NLD,{a1:[mix(16,104,u*(1-w*.8)),12,1],kop:mix(0,-6,u)});staploper(214,GR+18,.98,0,0,false,AMA,{kop:-4,a1:[mix(10,34,w),mix(14,60,w),1]});
 var B=function(v){return[mix(134,284,v),mix(GR-116,GR-114,v)-sin(v*PI)*170]};x.save();x.globalAlpha=u;streep(function(){for(var i=0;i<=30;i++){var p=B(i/30*u);i?x.lineTo(p[0],p[1]):x.moveTo(p[0],p[1])}},"rgba(255,240,210,.55)",[2,7],2);x.restore();
 for(i=0;i<5;i++){var v=((t-a.s)*.26+i/5);if(t<a.s||v-i/5<0)continue;v=v%1;var p=B(v);x.globalAlpha=min(1,sin(v*PI)*3)*u;vul(rood(p[0],p[1],15,[[0,"rgba(255,226,160,.8)"],[1,"rgba(255,226,160,0)"]]));ci(p[0],p[1],3.4,"#fff3d6")}x.globalAlpha=1;rand(.4)}

/* ---- planning of gewoon beginnen; samen lukt het ---- */
function sPlan(t){var a=L(7,0),b=L(7,1),c=L(7,2),z=.5,A=E.V==="nl"?NLD:NLD,u=deel(t,a.s-.3,a.e+.2),v=deel(t,b.s-.2,c.s+.2),w=deel(t,c.s-.5,c.s+.9),op=deel(t,c.s+.4,c.s+1.7);ZN=z;lucht(z);vul(rood(180,90,330,[[0,"rgba(255,246,222,.8)"],[1,"rgba(255,246,222,0)"]]));ci(180,90,25,"#fff7e4");rug(398,24,"#cba381",.010,2);acacia(340,440,1.2,"#8a6550",t);muur(GR-14,104);grond(GR-16);
 /* frame in aanbouw */
 x.save();x.translate(222,GR+4);x.rotate(mix(1.02,0,w));x.strokeStyle="#6a5a52";x.lineWidth=6;x.lineCap="round";x.lineJoin="round";x.beginPath();x.moveTo(0,0);x.lineTo(0,-150);if(v>.25){x.lineTo(mix(0,96,kl((v-.25)/.35)),-150)}x.stroke();if(v>.55){x.beginPath();x.moveTo(96,-150);x.lineTo(96,mix(-150,0,kl((v-.55)/.3)));x.stroke()}if(v>.8){x.lineWidth=4;x.beginPath();x.moveTo(0,-74);x.lineTo(96*kl((v-.8)/.2),-74);x.stroke()}if(op>0){x.globalAlpha=op;pan1(50,-152-(1-op)*30,128,24,8)}x.restore();
 var nx=mix(96,196,w),lp=w>0&&w<1?1:0,ham=v>0&&w<.1?abs(sin(t*6.4)):0;
 staploper(mix(290,338,w),GR+12,1.12,w*.8,lp*.7,true,E.V==="nl"?AMA:KO,{a1:w>.5?[mix(60,98,w),10,1]:[mix(20,86,min(1,v*4))-ham*34,mix(20,34,min(1,v*4))+ham*30,1],a2:w>.5?[70,20,1]:[mix(8,42,min(1,v*4)),30,1],kop:w>.5?-3:10,leun:mix(9*min(1,v*4),1,w),ding:w<.2&&v>.05?function(o){var l=(o.leun||0)*gr,sx=sin(l)*50,sy=o.hy-cos(l)*50,p=o.a1[0]*gr,e=o.a1[1]*gr;om(sx-sin(l)*4+sin(p)*29+sin(p+e)*31,sy+4+cos(p)*29+cos(p+e)*31,1,p+e-1.2,function(){x.fillStyle="#6d4a38";x.fillRect(-1.6,-20,3.2,24);x.fillStyle="#4a4e50";x.fillRect(-8,-25,16,7)})}:null});
 staploper(nx-44*w,GR+12,1.12,w*.9,lp*.8,false,A,{a1:w>.5?[98,8,1]:[46,58,1],a2:w>.5?[72,16,1]:[30,72,1],kop:w>.5?-3:11});
 if(w<.6){x.save();x.globalAlpha=1-w/.6;var py=GR-112,h=mix(30,188,u);x.translate(nx+44,py-36);x.rotate(.05);x.fillStyle="rgba(30,16,10,.22)";x.fillRect(5,6,56,h);x.fillStyle="#fbf7ea";x.fillRect(0,0,56,h);x.fillStyle="#e4dac2";x.fillRect(0,h-5,56,5);for(var i=0;i<Math.floor((h-12)/13);i++){x.strokeStyle="#7f9a5b";x.lineWidth=1.4;x.strokeRect(6,9+i*13,6,6);x.fillStyle="#b9ad96";x.fillRect(17,10.500+i*13,[32,24,29,20][i%4],3)}x.restore()}
 rand(.34)}

/* ---- regen: samen verder zoeken ---- */
function sRegen(t){var a=L(10,0),b=L(10,1),u=deel(t,a.s-1.6,a.s-.2),w=deel(t,a.s-.6,b.s+.4),z=deel(t,b.s+1.6,b.e),R=1-deel(t,b.e+.6,b.e+2.4)*.7;ZN=1;vul(lijnv(-60,460,[[0,kleur("#8aa0a4","#3c4852",u)],[1,kleur("#e6c094","#8a949a",u)]]));HE_STAD(x,402,{tint:["#66727a",Math.round(u*60)/100]});x.fillStyle=kleur("#b98a66","#7d6a5e",u);x.fillRect(-120,GR-118,W+240,106);x.fillStyle=kleur("#a37354","#66564d",u);x.fillRect(-120,GR-122,W+240,7);grond(GR-16,kleur("#c08a60","#7c6353",u),"#3a2a24");
 for(var i=0;i<7;i++)el(20+i*58+rnd(i)*20,GR+46+rnd(i+3)*70,22+rnd(i)*20,3.4,"rgba(190,205,212,"+.30*u+")");
 x.fillStyle="#54402f";x.fillRect(116,GR-198,7,192);x.fillRect(332,GR-190,7,184);x.fillStyle="rgba(24,14,10,.32)";x.fillRect(112,GR-10,236,34);
 vul(rood(236,GR-120,150,[[0,"rgba(255,196,112,"+.55*w+")"],[1,"rgba(255,196,112,0)"]]));trommel(226,GR+6,z>0?t:0,1);
 x.strokeStyle="#241a16";x.lineWidth=1.4;x.beginPath();x.moveTo(226,GR-192);x.lineTo(226,GR-138);x.stroke();x.fillStyle="#ffdf9e";x.beginPath();x.arc(226,GR-128,8,0,TAU);x.fill();x.fillStyle="#241a16";x.fillRect(220,GR-141,12,6);
 var x1=mix(-30,168,w),x2=mix(400,290,w),lp=w<1?1:0,kn=deel(t,b.s,b.s+1.1);
 staploper(x1,GR+14,1.06,w*2.3,lp,false,E.V==="nl"?NLD:KO,{a1:lp?null:[40+sin(t*2)*5*(1-z),14,1],a2:lp?null:[30,16,1],leun:kn*20,kop:kn*12});staploper(x2,GR+14,1.06,w*2.1,lp,true,AMA,{a1:lp?null:[38,14+sin(t*1.7+1)*5*(1-z),1],a2:lp?null:[26,18,1],leun:kn*18,kop:kn*12});
 x.beginPath();x.moveTo(98,GR-204);x.lineTo(360,GR-190);x.lineTo(360,GR-199);x.lineTo(98,GR-215);x.closePath();x.fillStyle="#6d7271";x.fill();x.fillStyle="#565b5a";for(i=0;i<22;i++)x.fillRect(100+i*12,GR-214+i*.72,3,9);
 x.strokeStyle="rgba(214,226,232,"+.42*u*R+")";x.lineWidth=1.1;x.beginPath();for(i=0;i<150;i++){var rx=rnd(i)*(W+60)-20,ry=((rnd(i+100)*900+t*820)%900)-330,dk=rx>100&&rx<356;if(dk&&ry>GR-214)continue;x.moveTo(rx,ry);x.lineTo(rx-3,ry+17)}x.stroke();
 x.strokeStyle="rgba(226,236,240,"+.6*u*R+")";for(i=0;i<16;i++){var dy=((t*1.5+rnd(i))%1);x.beginPath();x.moveTo(104+i*16.500,GR-204+i+dy*200);x.lineTo(104+i*16.500,GR-196+i+dy*200);x.stroke()}
 for(i=0;i<14;i++){var q=(t*2.2+rnd(i+20))%1;x.globalAlpha=(1-q)*.5*u*R;x.strokeStyle="#dbe5e8";x.lineWidth=1;x.beginPath();x.ellipse(rnd(i+5)*W,GR+40+rnd(i+9)*90,q*9,q*2.6,0,0,TAU);x.stroke()}x.globalAlpha=1;
 rand(.5)}

/* ---- drie wegen, en de ring is rond ---- */
function sWeg(t){var a=L(12,0),k=E.V==="k",u=deel(t,a.s-1.8,a.s+2.4),z=.2;lucht(z*.5);var zx=180,zy=mix(300,214,u);vul(rood(zx,zy,340,[[0,"rgba(255,244,216,.98)"],[.26,"rgba(255,226,170,.42)"],[1,"rgba(255,226,170,0)"]]));ci(zx,zy,42,"#fff7e4");ring(zx,zy,60,[0,1,2,3,4].map(function(i){return deel(t,a.s-1.2+i*.35,a.s-.4+i*.35)}),{d:4.2,leeg:"rgba(255,250,235,.55)"});
 rug(392,26,"#cba381",.010,1);rug(424,16,"#b98a66",.013,4);x.fillStyle=lijnv(420,660,[[0,"#b57d55"],[1,"#5f3a29"]]);x.fillRect(-120,430,W+240,420);
 [[40,30],[180,24],[320,30]].forEach(function(p,i){var v=k?deel(t,a.s-1,a.s):deel(t,a.s-.6+i*.35,a.s+.5+i*.35);x.fillStyle="rgba(246,226,186,"+(.20+.55*v)+")";x.beginPath();x.moveTo(168,640);x.quadraticCurveTo(mix(168,p[0],.35),540,p[0]-6,436);x.lineTo(p[0]+6,436);x.quadraticCurveTo(mix(192,p[0],.35),540,196,640);x.closePath();x.fill()});
 acacia(84,450,.7,"#8a6550",t);acacia(268,446,.55,"#8a6550",t+2);var s=.9;ZN=.2;staploper(150,GR+42,s,0,0,false,AMA,{kop:-3});staploper(206,GR+44,s,0,0,true,E.V==="nl"?NLD:KO,{kop:-3,a1:[mix(8,86,praat(a,t)),10,1]});
 if(k){var v=deel(t,a.s-.2,a.s+.9);x.save();x.globalAlpha=v;tekst("Hi Happy Electra",180,88,33,"#2b3947",800);tekst("happyelectra.africa",180,124,20,"#5a3d10",800);x.restore()}rand(.34)}

function scene(n){return n===2?sMaan:n===9?sDrie:n===4?(E.V==="nl"?sDoen:sTaak):n===5?sGift:n===7?sPlan:n===10?sRegen:n===12?sWeg:sMaan}
var KO2=(function(){var c=document.createElement("canvas");c.width=c.height=220;var g=c.getContext("2d"),d=g.createImageData(220,220);for(var i=0;i<d.data.length;i+=4){var v=rnd(i*.37)>.5?255:0;d.data[i]=d.data[i+1]=d.data[i+2]=v;d.data[i+3]=rnd(i*.71+3)*10}g.putImageData(d,0,0);return c})();
/* ondertitel: rustig, onderaan, met een streepje in de kleur van wie praat */
function onder(sp,t,vol){if(!sp)return;var u=min(deel(t,sp.s,sp.s+.2),1-deel(t,sp.e-.05,sp.e+.05)+.001),tk=vol?sp.t:sp.k,z=vol?16:20;x.save();x.globalAlpha=max(0,u);x.font="700 "+z+"px system-ui,-apple-system,'Segoe UI',Roboto,sans-serif";var r=[],c="";tk.split(" ").forEach(function(q){var n=c?c+" "+q:q;if(x.measureText(n).width>290&&c){r.push(c);c=q}else c=n});r.push(c);var w=max.apply(0,r.map(function(q){return x.measureText(q).width}))+34,lh=z*1.28,h=r.length*lh+16,y=560-h;x.fillStyle="rgba(24,18,16,.80)";x.beginPath();x.roundRect(180-w/2,y,w,h,10);x.fill();x.fillStyle=sp.w==="A"?"#e0a458":"#8fc0cf";x.beginPath();x.roundRect(180-w/2,y,5,h,2.5);x.fill();r.forEach(function(q,i){tekst(q,182,y+8+lh*(i+.5),z,"#fffaf0")});x.restore()}
window.HE_RUSTIG=function(cx,cv,t,env){E=env;var s=cv.width/W,oy=cv.height-H*s,SC=env.SC,i=0,z0=function(c){x=c;x.setTransform(s,0,0,s,0,oy);x.globalAlpha=1};
 if(env.modus!=="film"){z0(cx);x.save();if(env.modus==="begin"){sWeg0()}else{sWeg(env.DUUR)}x.restore();x.fillStyle=x.createPattern(KO2,"repeat");x.fillRect(-10,-420,W+20,H+430);return}
 while(i<SC.length-1&&t>=SC[i+1].s)i++;var u=i?kl((t-SC[i].s)/.8):1;z0(cx);x.save();scene(SC[u<1?i-1:i].n)(t);x.restore();
 if(u<1){if(cv2.width!==cv.width||cv2.height!==cv.height){cv2.width=cv.width;cv2.height=cv.height}z0(x2);x.save();scene(SC[i].n)(t);x.restore();x=cx;x.setTransform(1,0,0,1,0,0);x.globalAlpha=ease(u);x.drawImage(cv2,0,0);z0(cx)}
 x.fillStyle=x.createPattern(KO2,"repeat");x.fillRect(-10,-420,W+20,H+430);var z=1-t/1.2;if(z>0){x.globalAlpha=ease(z);vul("#12131c");x.globalAlpha=1}onder(env.sp,t,env.vol)};
function sWeg0(){var o=E.lijn;E=Object.assign({},E,{V:"x",lijn:function(){return{s:99,e:100}}});ZN=.2;var t=1;lucht(.1);vul(rood(180,230,340,[[0,"rgba(255,244,216,.98)"],[.26,"rgba(255,226,170,.42)"],[1,"rgba(255,226,170,0)"]]));ci(180,230,42,"#fff7e4");ring(180,230,60,[1,1,1,1,1],{d:4.2});HE_STAD(x,402);muur(GR-14,104);grond(GR-16);staploper(150,GR+8,1.05,0,0,false,AMA,{kop:-3});staploper(226,GR+10,1.05,0,0,true,KO,{kop:-3});rand(.36)}

})();
