(() => {
  'use strict';

  // Keep the actual speech inside this tab and its worker. Only the result of the exercise is saved.
  const normalize = text => text.toLowerCase().normalize('NFC')
    .replace(/[^\p{L}\p{N}]+/gu, ' ').trim();

  function matches(word, result, language) {
    const target = normalize(word);
    const heard = normalize(result.text || '');
    const article = language === 'es' ? /^(?:el|la|los|las|un|una) / : /^(?:the|a|an) /;
    if (!target || (heard !== target && heard.replace(article, '') !== target)) return false;
    return result.result?.length > 0 && result.result.every(part => part.conf >= 0.65);
  }

  function create(base, language, vocabulary) {
    const root = new URL(base + 'mochi/speech-v1/', location.href);
    const worker = new Worker(new URL('worker.js', root));
    const grammar = JSON.stringify([...new Set(vocabulary.map(normalize).filter(Boolean)), '[unk]']);
    let nextId = 0;
    let pending;
    function fail() {
      if (!pending) return;
      const current = pending;
      pending = null;
      clearTimeout(current.timer);
      current.reject(new Error('Speech recognition unavailable'));
    }
    worker.onerror = fail;
    worker.onmessage = ({data}) => {
      if (!pending || !data || pending.id !== data.recognizerId) return;
      if (data.event === 'error' || data.result === false) return fail();
      if (!['load','result','partialresult'].includes(data.event)) return;
      const current = pending;
      pending = null;
      clearTimeout(current.timer);
      current.resolve(data.result);
    };
    function send(message, timeout = 8000) {
      return new Promise((resolve, reject) => {
        pending = {id:message.recognizerId, resolve, reject, timer:setTimeout(fail, timeout)};
        worker.postMessage(message);
      });
    }
    worker.postMessage({action:'set', key:'logLevel', value:-1});
    const ready = send({action:'load', modelUrl:new URL(language + '.tar.gz', root).href}, 75000);

    async function check(word, samples, sampleRate) {
      const recognizerId = String(++nextId);
      worker.postMessage({action:'create', recognizerId, grammar, sampleRate});
      worker.postMessage({action:'set', recognizerId, key:'words', value:true});
      try {
        // Kaldi expects signed 16-bit amplitudes in a Float32Array.
        const data = samples.map(value => value * 32768);
        const chunk = await send({action:'audioChunk', recognizerId, sampleRate, data});
        const result = chunk.text ? chunk : await send({action:'retrieveFinalResult', recognizerId});
        return matches(word, result, language);
      } finally {
        worker.postMessage({action:'remove', recognizerId});
      }
    }

    return {ready, check, close() { fail(); worker.terminate(); }};
  }
  window.MochiTalkRecognizer = {create, matches};
})();
