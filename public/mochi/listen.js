(() => {
  'use strict';
  let current;
  // A single short-lived stream. No recorder, no buffer retained, no network transport.
  function stop() {
    const task=current;
    if (!task) return;
    current=null;
    clearTimeout(task.timer);
    cancelAnimationFrame(task.frame);
    task.stream?.getTracks().forEach(track=>track.stop());
    task.context?.close().catch(()=>{});
    task.resolve(false);
  }

  function listen(enabled, duration=5000, callbacks={}) {
    stop();
    return new Promise(resolve=>{
      const task={resolve};
      current=task;
      task.timer=setTimeout(stop,duration);
      if (!enabled) return;
      if (!navigator.mediaDevices?.getUserMedia || !window.AudioContext) {stop();return;}
      navigator.mediaDevices.getUserMedia({
        audio:{echoCancellation:true,noiseSuppression:true,autoGainControl:false},video:false
      }).then(stream=>{
        if (current!==task) {
          stream.getTracks().forEach(track=>track.stop());
          return;
        }
        task.stream=stream;
        callbacks.ready?.();
        clearTimeout(task.timer);
        task.timer=setTimeout(stop,Math.min(7000,duration));
        const context=task.context=new AudioContext();
        const analyser=context.createAnalyser();
        analyser.fftSize=2048;
        context.createMediaStreamSource(stream).connect(analyser);
        const samples=new Float32Array(analyser.fftSize);
        const start=performance.now();
        let floor=.002, voiced=0, previous=start;
        function sample(now) {
          if (task!==current) return;
          analyser.getFloatTimeDomainData(samples);
          let energy=0,crossings=0;
          for (let i=1;i<samples.length;i++) {
            energy+=samples[i]*samples[i];
            if (samples[i-1]*samples[i]<0) crossings++;
          }
          const level=Math.sqrt(energy/samples.length);
          const hz=crossings*context.sampleRate/(samples.length*2);
          if (now-start<330) floor=Math.max(floor,level*.8);
          else if (level>Math.max(.012,floor*2.4) && hz>70 && hz<1300) {
            voiced+=Math.min(45,now-previous);
          } else voiced=Math.max(0,voiced-42);
          previous=now;
          if (voiced>=150) {
            resolve(true);
            stop();
          } else task.frame=requestAnimationFrame(sample);
        }
        task.frame=requestAnimationFrame(sample);
      }).catch(error=>{if (current===task) { callbacks.error?.(error.name);stop(); }});
    });
  }
  document.addEventListener('visibilitychange',()=>{if(document.hidden)stop()});
  addEventListener('pagehide',stop);
  window.MochiVoice={listen,stop};
})();
