/* Markt, weggebruikers en beweging uit straat.html */
window.tekenMarkt = function(x,t,taak){
var W=360,H=640,TAU=Math.PI*2,PI=Math.PI,sin=Math.sin,cos=Math.cos,max=Math.max,min=Math.min,abs=Math.abs;
var kl=function(u){return u<0?0:u>1?1:u},ease=function(u){u=kl(u);return u*u*u*(u*(u*6-15)+10)},mix=function(a,b,u){return a+(b-a)*u},deel=function(t,a,b){return ease((t-a)/(b-a))},rnd=function(i){var s=sin(i*127.1+311.7)*43758.5453;return s-Math.floor(s)};
var hex=function(h){return[1,3,5].map(function(i){return parseInt(h.substr(i,2),16)})},kleur=function(a,b,u,al){a=hex(a);b=hex(b);u=kl(u);var r=a.map(function(v,i){return Math.round(mix(v,b[i],u))}).join(",");return al==null?"rgb("+r+")":"rgba("+r+","+al+")"};
function lijnv(y1,y2,st){var g=x.createLinearGradient(0,y1,0,y2);st.forEach(function(q){g.addColorStop(q[0],q[1])});return g}
function vul(f){x.fillStyle=f;x.fillRect(-80,-80,W+160,H+160)}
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
function hand(a,b,h,f){var s=sin(h),c=cos(h),P=function(l,z){return[a+s*l+c*z,b+c*l-s*z]};V([P(0,0).concat(2.9),P(6.5,-1.3).concat(3.1),P(6.5,1.5).concat(3.1)],f);[-3.1,-1,1.1,3.1].forEach(function(z,i){V([P(8,z).concat(1.45),P([14.6,16.4,16.2,14.4][i],z*1.32).concat(1.15)],f)});V([P(3,2.4).concat(1.8),P(9.6,7.4).concat(1.25)],f)}
function mens(o){ /* o: hoek-houding; tekent met de voeten op y=0, kijkt naar rechts */
 var hy=o.hy,l=(o.leun||0)*gr,sx=sin(l)*50,sy=hy-cos(l)*50,H1=o.huid,S=o.shirt,B1=o.broek,B2=o.broek2||B1;
 var arm=function(a,e,f,fs){a*=gr;e*=gr;var ax=sx+sin(l)*-4,ay=sy+4,bx=ax+sin(a)*29,by=ay+cos(a)*29,cx=bx+sin(a+e)*25,cy=by+cos(a+e)*25;V([[ax,ay,5.4],[bx,by,3.9]],o.mouw?fs:f);V([[bx,by,3.9],[cx,cy,2.7]],f);hand(cx,cy,a+e+.18,f);return[cx,cy]};
 var bn=function(q,f,sk){V([[0,hy,9.6],[q.k[0],q.k[1],6.2]],f);V([[q.k[0],q.k[1],6.1],[q.k[0]*.62+q.e[0]*.38-1.6,q.k[1]*.62+q.e[1]*.38,5.6],[q.e[0],q.e[1],3.3]],o.kort?sk:f);V([[q.h[0],q.h[1],3.6],[q.e[0],q.e[1],3.4],[q.t[0],q.t[1],2.5]],o.schoen||"#e9ddc8")};
 arm(o.a2[0],o.a2[1],o.huid2||H1,o.shirt2||S);bn(o.b2,B2,o.huid2||H1);if(!o.rok)bn(o.b1,B1,H1);else{bn(o.b1,H1,H1);var q=o.b1,r=o.b2;V([[0,hy-3,10.5],[q.k[0],q.k[1],8],[r.k[0],r.k[1],8],[mix(q.k[0],q.e[0],.55),mix(q.k[1],q.e[1],.55),7],[mix(r.k[0],r.e[0],.55),mix(r.k[1],r.e[1],.55),7]],o.rok)}
 V([[0,hy-2,10.2],[sx*.5,hy-26*cos(l),9.6],[sx,sy+7,11]],S);V([[sx,sy+5,5],[sx+sin(l)*8+1,sy-6,4.6]],H1);
 var hd=(o.kop||0)*gr+l*.6;om(sx+sin(l)*14+2,sy-16,1,hd,function(){
  if(o.haar==="vlecht"){V([[-6,-6,5],[-13,6+(o.zw||0),3.4],[-16,20+(o.zw||0)*2,1.8]],"#17131a")}
  if(o.haar==="knot")ci(-9,-10,5.2,"#17131a");
  V([[0,-3,9.6],[1.6,3,7.6],[4,8,3.6]],H1);V([[8.6,1,1.6],[11,3.4,1.1]],H1);
  if(o.haar==="doek"){V([[-1.5,-6,10.4],[-9,-8,6.6]],o.doek);V([[-12,-9,4.6],[-14,-4,3]],o.doek2||o.doek)}else if(o.haar==="grijs"){V([[-2,-6,9.7],[-6,-2,6.6]],"#a8a29b")}else V([[-1.8,-6,9.9],[-6.4,-1.6,6.4]],"#17131a")});
 return arm(o.a1[0],o.a1[1],H1,S)}
var KM={huid:"#4a2d1e",huid2:"#38210f",shirt:"#d9c9a8",shirt2:"#ae9f82",broek:"#2b3947",broek2:"#1f2a35",haar:"kort",schoen:"#efe3cc",mouw:1},
 MA={huid:"#3d2419",shirt:"#a8482f",broek:"#3d2419",haar:"doek",doek:"#cf9a3e",doek2:"#b07f2c",rok:"#7c2f22",mouw:1,schoen:"#2a1a14"},
 W1={huid:"#54331f",shirt:"#5f7d6b",broek:"#54331f",haar:"knot",rok:"#3d5548",mouw:1,schoen:"#2a1a14"},W2={huid:"#3b241b",shirt:"#c08b3e",broek:"#3b241b",haar:"doek",doek:"#7c2f22",doek2:"#5f2219",rok:"#8a5f28",mouw:1,schoen:"#2a1a14"};
function schim(a,b,s,z,fn){x.save();x.translate(a,b+1);x.transform(1,0,mix(-1.5,-.12,z),mix(-.32,-.10,z),0,0);x.globalAlpha=.30;fn();x.restore()}
function donk(o){var n,r={};for(n in o)r[n]=/^#/.test(o[n])?"#2a1610":o[n];return r}
function licht2(o,z){return Object.assign(donk(o),["huid","huid2","shirt","shirt2","broek","broek2","rok","schoen","doek","doek2"].reduce(function(r,n){if(o[n])r[n]="#ffe3ad";return r},{}))}
/* staan en lopen lopen in elkaar over; arm: [bovenarm, onderarm, hoeveel] */
function staploper(a,b,s,ph,w,fl,o,x1){x1=x1||{};var g=[0,.5].map(function(d){var p=ph+d;return been(0,0,uit(LOOP.h,p)*w+(1-w)*(d?-3:4),uit(LOOP.k,p)*w+(1-w)*3,uit(LOOP.e,p)*w)}),z=max(g[0].t[1],g[0].h[1],g[1].t[1],g[1].h[1])+3,q=cos(ph*TAU)*w,ar=function(b0,e0,v){return v?[mix(b0,v[0],v[2]),mix(e0,v[1],v[2])]:[b0,e0]};
 o=Object.assign({hy:-z,b1:g[0],b2:g[1],leun:3*w+(x1.leun||0),kop:x1.kop||0,a1:ar(-2-q*21,12-q*8,x1.a1),a2:ar(-2+q*21,12+q*8,x1.a2)},o);["k","e","t","h"].forEach(function(n){o.b1[n][1]-=z;o.b2[n][1]-=z});
 var f=function(k){om(0,0,s,0,function(){if(fl)x.scale(-1,1);mens(k)})};
 schim(a,b,s,ZN,function(){f(donk(o))});x.save();x.translate(a,b);x.save();x.translate(1.5,-1.1);f(licht2(o));x.restore();f(o);if(x1.ding)om(0,0,s,0,function(){if(fl)x.scale(-1,1);x1.ding(o)});x.restore()}
var ZN=0;
/* ---- voertuigen: b is de grond, naar rechts; ri draait om ---- */
function wielen(a,b,r,h,k){ci(a,b-r,r,"#1c1a1f");ci(a,b-r,r*.62,k||"#8b8f92");x.strokeStyle="rgba(20,18,24,.55)";x.lineWidth=1.2;for(var i=0;i<4;i++){var q=h+i*PI/2;x.beginPath();x.moveTo(a,b-r);x.lineTo(a+cos(q)*r*.6,b-r+sin(q)*r*.6);x.stroke()}}
function schaduw(a,b,w){el(a,b+1,w,4.5,"rgba(42,20,10,.26)")}
function rijder(o,zx,zy,ax,ay,vx,vy){/* zittend, handen aan het stuur, voeten op vx,vy */
 var B1=o.broek,knx=(zx+vx)/2+9,kny=(zy+vy)/2-9;V([[zx,zy,8],[knx,kny,6]],B1);V([[knx,kny,6],[vx,vy,3.6]],B1);V([[vx-3,vy+2,3],[vx+10,vy+2,2.6]],o.schoen||"#2a1a14");
 V([[zx,zy-1,9],[zx+4,zy-24,9],[zx+9,zy-42,10]],o.shirt);V([[zx+10,zy-41,5],[zx+(ax-zx)*.55,ay+(zy-41-ay)*.35+5,4]],o.shirt);V([[zx+(ax-zx)*.55,ay+(zy-41-ay)*.35+5,3.8],[ax-3,ay,2.8]],o.huid);hand(ax-4,ay,PI*.5,o.huid);
 V([[zx+11,zy-49,4.4],[zx+12,zy-55,4]],o.huid);om(zx+14,zy-64,1,.06,function(){V([[0,-3,9.2],[1.6,3,7.4],[4,8,3.4]],o.huid);V([[8.4,1,1.5],[10.6,3.4,1]],o.huid);if(o.helm){V([[-1.5,-5,11.2],[-4,0,9]],o.helm);x.fillStyle="rgba(20,24,34,.7)";x.fillRect(5,-6,6.5,6)}else if(o.haar==="doek")V([[-1.5,-6,10.4],[-9,-8,6.6]],o.doek);else V([[-1.8,-6,9.6],[-6.2,-1.6,6.2]],"#17131a")})}
function fiets(a,b,s,ri,k,t,o){x.save();x.translate(a,b);x.scale(s*ri,s);schaduw(0,0,42);[-29,30].forEach(function(q){x.strokeStyle="#1c1a1f";x.lineWidth=2.6;x.beginPath();x.arc(q,-17,16,0,TAU);x.stroke();x.strokeStyle="rgba(60,60,66,.5)";x.lineWidth=.7;for(var i=0;i<6;i++){var h=t*5+i*PI/3;x.beginPath();x.moveTo(q,-17);x.lineTo(q+cos(h)*15,-17+sin(h)*15);x.stroke()}});
 x.strokeStyle=k;x.lineWidth=3;x.lineCap="round";x.lineJoin="round";x.beginPath();x.moveTo(-29,-17);x.lineTo(-10,-44);x.lineTo(20,-44);x.lineTo(0,-17);x.lineTo(-29,-17);x.moveTo(-10,-44);x.lineTo(0,-17);x.moveTo(30,-17);x.lineTo(19,-52);x.stroke();x.fillStyle="#26222a";x.beginPath();x.roundRect(-20,-51,18,4.500,2);x.fill();var h=t*4.2;rijder(o,-11,-54,20,-58,2+cos(h)*7,-15+sin(h)*7);x.restore()}
function auto(a,b,s,ri,k,t,taxi){x.save();x.translate(a,b);x.scale(s*ri,s);schaduw(0,0,88);x.save();x.translate(0,sin(t*11)*.5);x.fillStyle=k;x.beginPath();x.roundRect(-84,-42,168,32,9);x.fill();x.beginPath();x.moveTo(-52,-40);x.lineTo(-38,-69);x.quadraticCurveTo(-35,-73,-28,-73);x.lineTo(20,-73);x.quadraticCurveTo(27,-73,31,-68);x.lineTo(50,-40);x.closePath();x.fill();x.fillStyle="#2b3a48";x.beginPath();x.moveTo(-43,-43);x.lineTo(-33,-65);x.lineTo(-6,-65);x.lineTo(-6,-43);x.closePath();x.fill();x.beginPath();x.moveTo(0,-43);x.lineTo(0,-65);x.lineTo(22,-65);x.lineTo(39,-43);x.closePath();x.fill();V([[12,-52,5]],"#1b1418");x.fillStyle="rgba(20,18,24,.22)";x.fillRect(-84,-24,168,3);if(taxi){x.fillStyle=taxi;x.fillRect(-84,-36,26,14);x.fillRect(58,-36,26,14)}x.fillStyle="#f6e3a8";x.beginPath();x.roundRect(77,-36,8,9,3);x.fill();x.fillStyle="#b5332a";x.fillRect(-85,-36,5,9);x.restore();wielen(-50,0,14.5,t*7);wielen(52,0,14.5,t*7);x.restore()}
var G=468;
function groente(a,b,k,n,r){for(var y=0;y<n;y++)for(var i=0;i<n+1-y;i++)ci(a+(i-(n-y)/2)*r*2,b-y*r*1.55-r,r,k[(i+y)%k.length])}
function kraam(a,k,i,t){V([[a+58,G+8,2.600],[a+58,G-104,2]],"#5d4330");x.fillStyle=k[0];x.beginPath();x.moveTo(a-14,G-92);x.quadraticCurveTo(a+58,G-146,a+130,G-92);x.closePath();x.fill();for(var j=0;j<4;j++){x.fillStyle=k[1];x.beginPath();x.moveTo(a+58,G-118);x.lineTo(a-14+j*36+10,G-92);x.lineTo(a-14+j*36+28,G-92);x.fill()}
 verkoop(a+(i%2?96:20),i,t);x.fillStyle="#8a5a36";x.fillRect(a,G-30,116,7);x.fillStyle="#6d4427";x.fillRect(a+6,G-23,5,31);x.fillRect(a+104,G-23,5,31);x.fillStyle="rgba(30,14,8,.25)";x.fillRect(a+6,G-23,104,20);
 var T=[["#d9482b","#c53a22"],["#e0a019","#efb93c"],["#4f7a4a","#6b9a5a"],["#7c3a5c","#93496f"],["#d97a2b","#e58d3c"]];groente(a+22,G-30,T[i%5],3,5);groente(a+58,G-30,T[(i+2)%5],3,5.4);groente(a+95,G-30,T[(i+4)%5],3,4.8)}
function verkoop(a,i,t){var K1=[W1,MA,W2,W1B][i%4];staploper(a,G+2,.70,0,0,i%2===1,K1,{kop:6+sin(t*1.1+i)*5,a1:[46+sin(t*1.4+i*2)*12,40,1],a2:[20,20,1]})}
var W1B=Object.assign({},W1,{shirt:"#d9b25a",rok:"#4d6f7a",haar:"doek",doek:"#4d6f7a",doek2:"#3b5660"}),W2B=Object.assign({},KM,{shirt:"#7f9a5b",shirt2:"#61783f",broek:"#4a3a30",broek2:"#3a2c24"}),KOB=Object.assign({},KM,{shirt:"#5f94a6",shirt2:"#47707e"}),KOC=Object.assign({},KM,{shirt:"#a8482f",shirt2:"#84351f"}),DC=Object.assign({},KM,{shirt:"#f4ead4",shirt2:"#d6c7a6",broek:"#26344a",broek2:"#1a2436"});
 const u=t-8.8, c=u*38;
 ZN=.55;
 vul(lijnv(0,470,[[0,"#8fb0b4"],[1,"#f3dcae"]]));
 ci(84,108,32,"#fff4cf");
 HE_STAD(x,G-52,{schuif:c,tint:["#f0cf98",.14]});
 x.fillStyle=lijnv(G-6,660,[[0,"#c9875a"],[1,"#7a4629"]]);
 x.fillRect(0,G-6,360,240);
 for(let i=0;i<6;i++) kraam(i*122-c,[["#d9482b","#fff3d8"],["#4f7a4a","#d9b25a"],["#5f94a6","#fff3d8"]][i%3],i%4,t);
 staploper(324-u*42,493,.81,u*.62,1,true,W1B);
 auto(-75+u*109,514,.82,1,"#e0a019",t,"#26344a");
 fiets(377-u*106,536,.94,-1,"#4f7a4a",t,KOB);
 const kijk=deel(u,.3,1.8);
 staploper(82+u*10,567,1.18,u*.46,1,false,DC,{
   a1:[38,83,kijk], kop:17*kijk,
   ding(o){
     const a=o.a1[0]*gr,b=a+o.a1[1]*gr;
     om(3+sin(a)*29+sin(b)*30,o.hy-46+cos(a)*29+cos(b)*30,1,.32,function(){
       x.fillStyle="#15161c";x.fillRect(-3,-16,6,24);
       x.fillStyle="#fff4cf";x.fillRect(-3,-14,2,18);
     });
   }
 });
 const zoom=deel(u,1.7,2.25);
 if(zoom) om(232,222,zoom,-.05,function(){
   function vak(a,b,w,h,r,k){x.fillStyle=k;x.beginPath();x.roundRect(a,b,w,h,r);x.fill()}
   vak(-81,-125,162,250,20,"#20202a");
   vak(-74,-118,148,236,14,"#fff8e9");
   vak(-24,-115,48,7,4,"#20202a");
   x.font="bold 20px system-ui";x.textAlign="center";x.fillStyle="#293951";x.fillText(taak,0,-74,135);
   for(let i=0;i<3;i++){
     ci(-51,i*26-46,6,"#477764");vak(-36,i*26-50,94-12*i,8,4,"#d8cdb6");
   }
   vak(-62,32,124,62,10,"#f4dda9");
   ci(-35,63,16,"#bf8220");ci(-35,63,12,"#ffd36a");
   for(let i=0;i<3;i++)ci(2+i*17,63,4,"#805528");
 });
};
