"""Build a complete voice pack from public prompts before switching the player."""
import base64
import fcntl
import json
import math
import os
import re
import sqlite3
import subprocess
import sys
import time
import unicodedata
from array import array
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
PRIVATE = ROOT.parent / 'private'
WORK = PRIVATE / 'mochi-voice'
sys.path.insert(0, str(PRIVATE / 'voice-deps'))
import websocket

PROMPTS = {
    'es': 'Lee exactamente el texto, sin agregar ni quitar nada. Habla en español latinoamericano neutro, con voz cálida, alegre y tranquila, como una maestra de preescolar que sonríe. Despacio y muy claro. Nunca grave, dramática ni susurrada. Solo lee la frase entre comillas.',
    'en': 'Read the text exactly, adding and removing nothing. Speak in friendly American English, warm, cheerful and calm, like a smiling preschool teacher. Slow and very clear. Never deep, dramatic or whispered. Only read the quoted phrase.'
}


def config():
    # The scheduled process alone can use the existing server-side connection.
    source = (PRIVATE / 'mochi-voice-source').read_text().strip()
    for line in Path(source).read_text().splitlines():
        match = re.match(r'^\s*(?:OPENAI_TOKEN|OPENAI_API_KEY)\s*=\s*[\'"]?([^\s\'"]+)', line)
        if match:
            return match.group(1)
    raise RuntimeError('Missing connection')


def normalized(text):
    return ''.join(c for c in unicodedata.normalize('NFC', text).lower() if c.isalnum())


def number(lang, n):
    es = 'cero uno dos tres cuatro cinco seis siete ocho nueve diez once doce trece catorce quince dieciséis diecisiete dieciocho diecinueve veinte veintiuno veintidós veintitrés veinticuatro veinticinco veintiséis veintisiete veintiocho veintinueve'.split()
    en = 'zero one two three four five six seven eight nine ten eleven twelve thirteen fourteen fifteen sixteen seventeen eighteen nineteen'.split()
    digits = es if lang == 'es' else en
    if n < len(digits):
        return digits[n]
    if n >= 100:
        if lang == 'en':
            return en[n // 100] + ' hundred'
        return 'cien doscientos trescientos cuatrocientos quinientos seiscientos setecientos ochocientos novecientos'.split()[n // 100 - 1]
    tens = 'veinte treinta cuarenta cincuenta sesenta setenta ochenta noventa' if lang == 'es' else 'twenty thirty forty fifty sixty seventy eighty ninety'
    return tens.split()[n // 10 - 2] + ((' y ' if lang == 'es' else ' ') + digits[n % 10] if n % 10 else '')


def record(token, voice, lang, text):
    conn = websocket.create_connection('wss://api.openai.com/v1/realtime?model=gpt-realtime-2.1-mini',
                                       header=['Authorization: Bearer ' + token], timeout=35)
    audio = bytearray()
    transcript = ''
    spoken = re.sub(r'\d+', lambda n: number(lang, int(n.group())), text)
    try:
        conn.send(json.dumps({'type': 'session.update', 'session': {'type': 'realtime', 'instructions': PROMPTS[lang],
            'output_modalities': ['audio'], 'audio': {'output': {'voice': voice, 'format': {'type': 'audio/pcm', 'rate': 24000}}}}}))
        while True:
            message = json.loads(conn.recv())
            kind = message['type']
            if kind == 'session.updated':
                conn.send(json.dumps({'type': 'response.create', 'response': {'conversation': 'none',
                    'input': [{'type': 'message', 'role': 'user', 'content': [{'type': 'input_text', 'text': '“' + spoken + '”'}]}]}}))
            elif kind == 'response.output_audio.delta':
                audio.extend(base64.b64decode(message['delta']))
            elif kind == 'response.output_audio_transcript.done':
                transcript = message['transcript']
            elif kind == 'error':
                raise RuntimeError('Recording failed')
            elif kind == 'response.done':
                if message['response']['status'] != 'completed' or normalized(transcript) not in (normalized(spoken), normalized(text)):
                    raise ValueError('Transcript mismatch')
                break
    finally:
        conn.close()
    samples = array('h', audio)
    start, end = 0, len(samples)
    while start < end and abs(samples[start]) < 185:
        start += 1
    while end > start and abs(samples[end - 1]) < 185:
        end -= 1
    if end - start < 2000:
        raise ValueError('Empty audio')
    samples = samples[max(0, start - 500):end + 1400]
    valid = [v for v in samples if abs(v) > 190]
    gain = min(28500 / max(map(abs, valid)), 4400 / math.sqrt(sum(v*v for v in valid) / len(valid)))
    return array('h', (round(v*gain) for v in samples)).tobytes() + bytes(3600)


def write(path, data):
    tmp = path.with_suffix('.tmp')
    tmp.write_bytes(data)
    if path.suffix!='.pcm':
        tmp.chmod(0o644)
    os.replace(str(tmp), str(path))


def pack(voice, lines, dest):
    public = ROOT / 'public/mochi'
    timings = {}
    result = {}
    for lang, phrases in lines.items():
        data = bytearray()
        timings[lang] = {}
        for i, (offset, text) in enumerate(phrases):
            clip = (WORK / voice / (lang + str(i) + '.pcm')).read_bytes()
            span = [round(len(data)/48000, 5), round((len(clip)-2400)/48000, 5)]
            timings[lang][offset] = span
            key = lang + '|' + re.sub(r'[¡!¿?.,;:«»"“”()…]', '', text.lower()).strip()
            result[key] = {'a': 'audio/' + voice + '-' + lang + '.mp3', 'start': span[0], 'duration': span[1]}
            data.extend(clip)
        path = dest / 'audio' / (voice + '-' + lang + '.mp3')
        mp3 = subprocess.check_output(['ffmpeg', '-loglevel', 'error', '-f', 's16le', '-ar', '24000', '-ac', '1',
                                       '-i', 'pipe:0', '-b:a', '64k', '-f', 'mp3', 'pipe:1'], input=bytes(data))
        write(path, mp3)
    for name in ('guide-voices', 'math-voices'):
        js = (public / (name + '.js')).read_text()
        prefix, raw = js.split(' = ', 1)
        index = json.loads(raw.strip().rstrip(';'))
        for lang, entries in index.items():
            for key, span in entries.items():
                entries[key] = timings[lang][span[0]]
        write(dest / (name + '-' + voice + '.js'), (prefix + ' = ' + json.dumps(index) + ';\n').encode())
    write(dest / ('voces-' + voice + '.json'), json.dumps(result).encode())


def run():
    WORK.mkdir(mode=0o700, exist_ok=True)
    lock = (WORK / 'lock').open('w')
    try:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
    except BlockingIOError:
        return
    db = sqlite3.connect(str(PRIVATE / 'education.sqlite'), timeout=10)
    voice = db.execute('SELECT requested FROM mochi_voice_choice WHERE id=1').fetchone()[0]
    if not voice:
        return
    lines = json.loads((ROOT / 'content/mochi/voice-lines.json').read_text())
    dest = Path((PRIVATE / 'mochi-voice-assets').read_text().strip())
    folder = WORK / voice
    folder.mkdir(mode=0o700, exist_ok=True)
    remaining = [(lang, i, text) for lang, entries in lines.items() for i, (_, text) in enumerate(entries)
                 if not (folder / (lang + str(i) + '.pcm')).is_file()]
    try:
        token = config()
        with db:
            db.execute('UPDATE mochi_voice_choice SET pending=? WHERE requested=?', (len(remaining),voice))
        for lang, i, text in remaining:
            if db.execute('SELECT requested FROM mochi_voice_choice WHERE id=1').fetchone()[0] != voice:
                return
            for attempt in range(4):
                try:
                    clip = record(token, voice, lang, text)
                    break
                except (ValueError, RuntimeError, OSError, websocket.WebSocketException):
                    if attempt == 3:
                        raise
                    time.sleep(1 + attempt * 3)
            write(folder / (lang + str(i) + '.pcm'), clip)
            with db:
                db.execute('UPDATE mochi_voice_choice SET pending=MAX(0,pending-1),last_error=0 WHERE requested=?', (voice,))
        pack(voice, lines, dest)
        with db:
            db.execute('UPDATE mochi_voice_choice SET active=?,requested=NULL,pending=0,last_error=0 WHERE requested=?', (voice,voice))
    except Exception:
        with db:
            db.execute('UPDATE mochi_voice_choice SET last_error=1 WHERE requested=?', (voice,))
        raise


if __name__ == '__main__':
    os.umask(0o077)
    if sys.argv[1:] == ['--check']:
        print('Recording OK', len(record(config(), 'marin', 'es', '¡Muy bien!')))
    else:
        run()
