'use strict';

// Assemble the fixed, local-only worker and language models from verified upstream archives.
// Run in a staging directory with Node, npm, tar and curl. Copy the output to /learn/mochi/speech-v1/.
const fs = require('node:fs');
const {execFileSync} = require('node:child_process');
const {createHash} = require('node:crypto');

function verify(file, expected) {
  const actual = createHash('sha256').update(fs.readFileSync(file)).digest('hex');
  if (actual !== expected) throw new Error('Unexpected file: ' + file);
}

const run = (cmd, args) => execFileSync(cmd, args, {stdio: 'inherit'});
const models = [
  ['en', 'vosk-model-small-en-us-0.15', '30f26242c4eb449f948e42cb302dd7a686cb29a3423a8367f99ff41780942498'],
  ['es', 'vosk-model-small-es-0.42', '09b239888f633ef2f0b4e09736e3d9936acfd810bc65d53fad45261762c6511f'],
];
const packageName = 'vosk-browser-0.0.8.tgz';
if (!fs.existsSync(packageName)) run('npm', ['pack', 'vosk-browser@0.0.8']);
verify(packageName, 'fd16fc7e64c935d7a79cf07c8f67d84232b6485376a59144af8a234979a9a4b4');
run('tar', ['-xf', packageName, 'package/dist/vosk.js']);
const bundle = fs.readFileSync('package/dist/vosk.js','utf8');
const encoded = bundle.match(/var WorkerFactory = createBase64WorkerFactory\('([^']+)'/)[1];
fs.writeFileSync('worker.js', Buffer.from(encoded,'base64'));
verify('worker.js', '7ba6b482f49ff3d49290b85f4ca13d5c6a5787b237cac1c6d15129668d36f529');
for (const [lang, name, hash] of models) {
  const archive = lang + '.zip';
  if (!fs.existsSync(archive)) run('curl', ['-fsSL', 'https://alphacephei.com/vosk/models/' + name + '.zip', '-o', archive]);
  verify(archive, hash);
  run('tar', ['-xf', archive]);
  run('tar', ['-czf', lang + '.tar.gz', name]);
}
run('curl', ['-fsSL', 'https://www.apache.org/licenses/LICENSE-2.0.txt', '-o', 'LICENSE.txt']);
