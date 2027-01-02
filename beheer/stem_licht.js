/* Lichte spraakcompressie naar universele MP3 in de browser (opdracht 150 + 151, John 2-1-2027).
 * Gebruikt beheer/lame.min.js (lamejs v1.2.1, LGPL-3.0, alleen in de werkplaats geladen).
 * Waarom MP3 en geen WebM/Ogg: iOS Safari (iPhone) en oudere browsers spelen Ogg/Opus en WebM/Opus
 * niet betrouwbaar af in <audio>. MP3 (audio/mpeg, 24 kbps mono, ca. 3 kB/s -> 199 s ~ 595 kB < 700 kB)
 * speelt op elke iPhone, Android-telefoon en oude browser.
 */
(function(){
"use strict";
function b64NaarU8(b64){
  var bin=atob(b64), len=bin.length, arr=new Uint8Array(len);
  for(var i=0;i<len;i++) arr[i]=bin.charCodeAt(i);
  return arr;
}
function u8NaarB64(u8){
  var s="", chunk=0x8000;
  for(var i=0;i<u8.length;i+=chunk){
    s+=String.fromCharCode.apply(null,u8.subarray(i,i+chunk));
  }
  return btoa(s);
}
function leesWav(u8){
  if(u8.length<44||u8[0]!==0x52||u8[1]!==0x49||u8[2]!==0x46||u8[3]!==0x46) return null;
  var dv=new DataView(u8.buffer,u8.byteOffset,u8.byteLength);
  var pos=12, ch=1, sr=24000, bps=16, dataOff=-1, dataLen=0;
  while(pos+8<=u8.length){
    var id=String.fromCharCode(u8[pos],u8[pos+1],u8[pos+2],u8[pos+3]);
    var sz=dv.getUint32(pos+4,true);
    if(id==="fmt "&&sz>=16){
      ch=dv.getUint16(pos+10,true)||1;
      sr=dv.getUint32(pos+12,true)||24000;
      bps=dv.getUint16(pos+22,true)||16;
    }else if(id==="data"){
      dataOff=pos+8; dataLen=Math.min(sz,u8.length-dataOff); break;
    }
    pos+=8+sz+(sz&1);
  }
  if(dataOff<0||dataLen<2) return null;
  var n=Math.floor(dataLen/(ch*(bps===8?1:2)));
  var pcm=new Int16Array(n);
  if(bps===8){
    for(var i=0;i<n;i++) pcm[i]=(u8[dataOff+i*ch]-128)<<8;
  }else{
    for(var j=0;j<n;j++) pcm[j]=dv.getInt16(dataOff+j*ch*2,true);
  }
  return {sr:sr,pcm:pcm};
}
function naarMp3(wav){
  if(!window.lamejs||!window.lamejs.Mp3Encoder) return null;
  var enc=new window.lamejs.Mp3Encoder(1,wav.sr,24);
  var delen=[], blok=1152, tot=0;
  for(var i=0;i<wav.pcm.length;i+=blok){
    var d=enc.encodeBuffer(wav.pcm.subarray(i,i+blok));
    if(d&&d.length){ delen.push(new Uint8Array(d.buffer,d.byteOffset,d.byteLength)); tot+=d.length; }
  }
  var rest=enc.flush();
  if(rest&&rest.length){ delen.push(new Uint8Array(rest.buffer,rest.byteOffset,rest.byteLength)); tot+=rest.length; }
  if(tot<64) return null;
  var uit=new Uint8Array(tot), p=0;
  for(var k=0;k<delen.length;k++){ uit.set(delen[k],p); p+=delen[k].length; }
  return uit;
}
window.HE_STEM_LICHT=function(mime,b64){
  if(!b64||mime==="audio/mpeg") return Promise.resolve({mime:mime||"audio/mpeg",data:b64});
  try{
    var wav=leesWav(b64NaarU8(b64));
    if(wav){
      var mp3=naarMp3(wav);
      if(mp3) return Promise.resolve({mime:"audio/mpeg",data:u8NaarB64(mp3),bytes:mp3.length});
    }
  }catch(_){}
  return Promise.resolve({mime:mime,data:b64});
};
})();
