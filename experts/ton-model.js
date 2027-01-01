'use strict';
// SI units unless the output key specifies otherwise. Run with node experts/ton-model.js.
function litres(D,L,A,deg) {
  const r=D/2, dx=L/4096;
  let volume=0;
  for(let j=0;j<4096;j++){
    const y=Math.max(-r,Math.min(r,A/2-(j+.5)*dx*Math.tan(deg*Math.PI/180)));
    volume+=dx*(r*r*Math.acos(y/r)-y*Math.sqrt(r*r-y*y));
  }
  return volume*1000;
}

function model(short,k){
  const pick=(a,b,c)=>[a,b,c][k];
  // 02.34 rows 7–14. Tolerances are scenarios, not measurements.
  const D=(short ? 0.57:.48)+(k-1)*.005, L=(short ? 0.52:.75)+(k-1)*.005;
  const A=(short ? 0.40:.34)-(k-1)*.005, wall=short ? pick(4,5,6):pick(3,4,5);
  const B=D+.002*wall, empty=short ? pick(5,6,7):pick(4,4.5,5);
  const water={};
  for(const angle of [10,15,20,25,30])water[angle+'°']=litres(D,L,A,angle);
  const theta=Math.PI/9, c=Math.cos(theta), s=Math.sin(theta), g=9.81;
  const wet=pick(6,12,20), fill=pick(15,20,30), m=empty+wet+fill;
  const wheel=pick(60,90,120), ratio=B/.15, rpm=wheel/ratio;
  const v=Math.PI*B*rpm/60, critical=30/Math.PI*Math.sqrt(2*g*c/D);
  // Equivalent rolling resistance plus displaced laundry. Thin shell start proxy.
  const normal=m*g*c, axial=m*g*s, roll=normal*pick(.01,.025,.05);
  const F=roll+wet*g*c*pick(.1,.2,.3)*D/B;
  const start=F+m*v/pick(4,3,2), grip=pick(.15,.3,.45)*150;
  const eta=pick(.75,.65,.55), P=F*v, peak=start*v;
  const Wh=P/eta*pick(20,30,45)/60, solar=200*pick(4,5,6)*.7;
  const span=short ? 0.69:.59, base=short ? 0.45:.67;
  const beam=normal/2, W=(30**4-26**4)/180;
  const steel=2*(span+base+.2885+.445)+8*.003;
  // Illustrative free ring: opposed point forces, small deflections, mm and N.
  const width=(D-A)*500, R=(D+A)*250, I=wall*width**3/12;
  const oval=(Math.PI/4-.5)*normal/4*R**3/(pick(1200,900,600)*I);
  const pitch=pick(120,100,80);
  const work=.579484153742414+1.2643290627107215+4.804450438300742+.9658069229040235;
  const drum=short ? pick(33000,37000,45000)/1483 : 12.811867835468645, freight=4.615384615384615, stock=pick(5.5,7.5,10);
  const wash=pick(20,30,45), minutes=5+wash+5;
  const timeLimit=Math.floor(480/minutes), energyLimit=Math.floor(solar/Wh);
  const fixed=roll+m*v/pick(4,3,2), offsetForce=wet*g*c*D/B;
  const slip=100*(grip-fixed)/offsetForce;
  const spring=p=>Math.ceil((fixed+p*offsetForce)/(grip/150));
  const fullWater=short?36:57, full=empty+20+fullWater;
  const fullNormal=full*g*c, fullAxial=full*g*s;
  return {slip,spring10:spring(.1),spring20:spring(.2),spring30:spring(.3),
    spring40:spring(.4),spring50:spring(.5),drag:.2*axial,fullDrag:.2*fullAxial,
    fullWater,full,fullRoller:fullNormal/4,fullBeam:fullNormal/2,
    fullStress:fullNormal*span*1000/(8*W),fullAxial,
    fullTip:full*Math.min(base,span+.06)/1.8,tipKg:m*Math.min(base,span+.06)/1.8,
    wash,minutes,timeLimit,energyLimit,D:D*1000,B:B*1000,A:A*1000,L:L*1000,wall,empty,wet,fill,m,
    volume:Math.PI*D*D*L*250,...water,wheel,ratio,rpm,v,critical,
    fraction:rpm/critical*100,roll,F,start,grip,margin:grip-start,
    torque:F*.075,launch:start*.075,P,peak,current:P/eta/24,surge:peak/eta/24,
    Wh,battery:Math.floor(24*9*.5/Wh),solar,cycles:Math.min(timeLimit,energyLimit),
    roller:normal/4,beam,stress:beam*span*1000/4/W,axial,slide:axial/normal,
    tip:m*g*Math.min(base,span+.06)/2/.9,steel,total:steel+1+.5+6*.003,
    oval:short ? oval:null,bolts:short ? Math.ceil(Math.PI*D*1000/pitch):null,
    drop:100*(L*s+(D-A)*c/2),reach:100*Math.hypot(L,(D-A)/2),
    work,drum,stock,freight:short ? null:freight,
    subtotal:work+drum+stock+(short ? 0:freight)};
}
const drums=[false,true].map(short=>[0,1,2].map(k=>model(short,k)));
if(typeof module!=='undefined'){
  module.exports={drums,litres};
  if(require.main===module)for(const scenarios of drums)console.table(scenarios);
}
