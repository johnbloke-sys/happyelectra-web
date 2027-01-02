/* Lichte spraakcompressie in de browser (opdracht 150, John 2-1-2027).
 * Eigen code (geen externe bibliotheek, geen licentiebeperkingen).
 * Als de server geen ffmpeg heeft, zet dit script een ruwe WAV van Google in de browser van John
 * om naar lichte audio (~20 kbps Opus/WebM/Ogg of AAC/MP4, ca. 2,5 kB/s -> 199 s = ~500 kB < 700 kB).
 */
(function(){
"use strict";
function b64NaarBuf(b64){
  var bin=atob(b64), len=bin.length, arr=new Uint8Array(len);
  for(var i=0;i<len;i++) arr[i]=bin.charCodeAt(i);
  return arr.buffer;
}
function blobNaarB64(blob){
  return new Promise(function(resolve,reject){
    var r=new FileReader();
    r.onload=function(){
      var s=String(r.result||""), i=s.indexOf(",");
      resolve(i>=0?s.slice(i+1):"");
    };
    r.onerror=reject;
    r.readAsDataURL(blob);
  });
}
function kiesMime(){
  if(!window.MediaRecorder||!MediaRecorder.isTypeSupported) return "";
  var lijst=["audio/ogg;codecs=opus","audio/webm;codecs=opus","audio/mp4","audio/webm"];
  for(var i=0;i<lijst.length;i++) if(MediaRecorder.isTypeSupported(lijst[i])) return lijst[i];
  return "";
}
window.HE_STEM_LICHT=function(mime,b64){
  if(!b64||mime==="audio/mpeg") return Promise.resolve({mime:mime||"audio/mpeg",data:b64});
  var doelMime=kiesMime(), AC=window.AudioContext||window.webkitAudioContext;
  if(!doelMime||!AC) return Promise.resolve({mime:mime,data:b64});
  var ac;
  try{ ac=new AC(); }catch(_){ return Promise.resolve({mime:mime,data:b64}); }
  return ac.decodeAudioData(b64NaarBuf(b64)).then(function(buf){
    return new Promise(function(resolve){
      var dest=ac.createMediaStreamDestination();
      var src=ac.createBufferSource();
      src.buffer=buf;
      src.connect(dest);
      var chunks=[], rec;
      try{ rec=new MediaRecorder(dest.stream,{mimeType:doelMime,audioBitsPerSecond:20000}); }
      catch(_){ ac.close(); resolve({mime:mime,data:b64}); return; }
      rec.ondataavailable=function(e){ if(e.data&&e.data.size>0) chunks.push(e.data); };
      rec.onstop=function(){
        ac.close();
        var blob=new Blob(chunks,{type:doelMime.split(";")[0]});
        if(blob.size<64||blob.size>=b64.length*0.75){ resolve({mime:mime,data:b64}); return; }
        blobNaarB64(blob).then(function(outB64){
          resolve({mime:doelMime.split(";")[0],data:outB64,bytes:blob.size});
        }).catch(function(){ resolve({mime:mime,data:b64}); });
      };
      src.onended=function(){ setTimeout(function(){ if(rec.state!=="inactive") rec.stop(); },120); };
      rec.start();
      src.start(0);
    });
  }).catch(function(){ try{ac.close();}catch(_){} return {mime:mime,data:b64}; });
};
})();
