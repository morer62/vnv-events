import assert from 'node:assert/strict';
import { spawn, execFileSync } from 'node:child_process';
import { mkdtemp, readFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { createServer } from 'node:net';

const socket = createServer();
await new Promise(resolve => socket.listen(0, '127.0.0.1', resolve));
const port = socket.address().port;
await new Promise(resolve => socket.close(resolve));
const dir = await mkdtemp(join(tmpdir(), 'waterfront-http-'));
const origin = 'http://127.0.0.1:' + port;
const env = { ...process.env, WATERFRONT_ENV:'local', WATERFRONT_URL:origin, WATERFRONT_DSN:'sqlite:' + join(dir,'sandbox.sqlite'), WATERFRONT_CAPTURE_DIR:dir };
execFileSync('php', ['bin/club.php','migrate'], { env, windowsHide:true });
const server = spawn('php',['-S','127.0.0.1:' + port,'-t','public'],{ env, windowsHide:true, stdio:'ignore' });
const signup = { email:'test-local@example.test', name:'QA Member', password:'test pantry clock 207', adult_terms:true };

async function api(action, data, token) {
    const headers = { 'Content-Type':'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(origin + '/api.php?action=' + action, { headers, method:data === undefined ? 'GET':'POST', body:data === undefined ? undefined : JSON.stringify(data) });
}

try {
    let landing;
    for (let i = 0; i < 30 && !landing; i++) {
        try { landing = await fetch(origin); } catch { await new Promise(resolve => setTimeout(resolve,100)); }
    }
    assert.equal(landing?.status,200);
    assert.match(await landing.text(), /Things to do in South Florida/);
    assert.equal((await api('signup',signup)).status,200);
    assert.equal((await api('login',signup)).status,403);
    const entry = JSON.parse((await readFile(join(dir,'mail.jsonl'),'utf8')).trim());
    const url = new URL(entry.url);
    assert.equal(url.origin,origin);
    assert.equal((await fetch(url)).status,200);
    assert.equal((await api('login',signup)).status,403,'mail scanner GET must not verify account');
    assert.equal((await fetch(url, {method:'POST',body:new URLSearchParams({action:'verify',token:url.searchParams.get('token')})})).status,403,'website requires session CSRF protection');
    assert.equal((await api('verify',{token:url.searchParams.get('token')})).status,200);
    const login = await api('login',signup);
    assert.equal(login.status,200);
    const { token } = await login.json();
    const home = await api('home',undefined,token);
    assert.equal(home.status,200);
    const dashboard = await home.json();
    assert.equal(dashboard.user.status,'pending');
    assert.equal(dashboard.experiences.length,0);
    assert.equal((await api('read-notices',{},'unknown')).status,401);
    assert.equal((await api('delete',{password:signup.password,confirm:true},token)).status,200);
    assert.equal((await api('home',undefined,token)).status,401);
    console.log('HTTP smoke passed: isolated landing, verify, CSRF, sessions, dashboard and deletion.');
} finally {
    server.kill();
}
