"""Build Mochi's two guide tracks from the public script only.

Run from the repo root with edge-tts and FFmpeg. Never import profiles,
family videos, notes or any other user data into this script.
"""
import asyncio
import hashlib
import json
import subprocess
import unicodedata
from array import array
from pathlib import Path

import edge_tts

VOICES = {"es": "es-VE-SebastianNeural", "en": "en-US-GuyNeural"}
RATE = "-19%"
SAMPLE_RATE = 24000
CACHE = Path("artifacts/mochi/studio/guide")
PUBLIC = Path("public/mochi")


def key(text):
    text = unicodedata.normalize("NFC", text).replace("’", "'").strip(" .!¡?¿,:;")
    return text if len(text) == 1 and text.isupper() else text.lower()


async def record(voice, text, slots):
    digest = hashlib.sha256(f"{voice}:{RATE}:{text}".encode()).hexdigest()
    path = CACHE / f"{digest}.mp3"
    if path.is_file():
        return path
    async with slots:
        for attempt in range(5):
            try:
                data = bytearray()
                speech = edge_tts.Communicate(text, voice, rate=RATE, boundary="WordBoundary")
                async for chunk in speech.stream():
                    if chunk["type"] == "audio":
                        data.extend(chunk["data"])
                if len(data) < 1500:
                    raise ValueError("Incomplete clip")
                path.write_bytes(data)
                return path
            except Exception:
                if attempt == 4:
                    raise
                await asyncio.sleep(2 ** attempt)


def decode(path):
    samples = array("h", subprocess.check_output([
        "ffmpeg", "-v", "error", "-i", str(path), "-ar", str(SAMPLE_RATE),
        "-ac", "1", "-f", "s16le", "-"
    ]))
    # Keep breath and consonants around the first and last audible samples.
    first = next(i for i, value in enumerate(samples) if abs(value) > 180)
    tail = next(i for i, value in enumerate(reversed(samples)) if abs(value) > 180)
    return samples[max(0, first - 1440):len(samples) - max(0, tail - 2400)]


def assemble(lang, clips):
    track = array("h")
    index = {}
    for phrase, path in clips:
        samples = decode(path)
        index[phrase] = [round(len(track) / SAMPLE_RATE, 4), round(len(samples) / SAMPLE_RATE, 4)]
        track.extend(samples)
        track.extend([0] * 2400)
    subprocess.run([
        "ffmpeg", "-v", "error", "-y", "-f", "s16le", "-ar", str(SAMPLE_RATE),
        "-ac", "1", "-i", "-", "-c:a", "libmp3lame", "-b:a", "48k",
        str(PUBLIC / "audio" / f"guide-{lang}.mp3")
    ], input=track.tobytes(), check=True)
    return index


async def main():
    CACHE.mkdir(parents=True, exist_ok=True)
    script = json.loads(Path("content/mochi/guide.json").read_text(encoding="utf-8"))
    slots = asyncio.Semaphore(3)
    tracks = {}
    for lang, voice in VOICES.items():
        lines = {}
        for text in script[lang]:
            lines.setdefault(key(text), text)
        items = list(lines.items())
        clips = []
        for start in range(0, len(items), 25):
            batch = items[start:start+25]
            paths = await asyncio.gather(*(record(voice, text, slots) for _, text in batch))
            clips.extend((phrase, path) for (phrase, _), path in zip(batch, paths))
            print(lang, len(clips), "of", len(items), flush=True)
        tracks[lang] = assemble(lang, clips)
    data = json.dumps(tracks, ensure_ascii=False, separators=(",", ":"))
    (PUBLIC / "guide-voices.js").write_text(f"window.MochiNarration={data};\n", encoding="utf-8")


if __name__ == "__main__":
    asyncio.run(main())
