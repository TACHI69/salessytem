# Narration via ElevenLabs (key injected by the environment's proxy) -> voice/raw.mp3, voice/words_raw.json
import json, subprocess, base64, sys
text = open("voice/script.txt").read().strip()
body = {"text": text, "model_id": "eleven_multilingual_v2", "seed": 1628,
        "voice_settings": {"stability": 0.6, "similarity_boost": 0.8, "style": 0.0, "speed": 1.08, "use_speaker_boost": True}}
r = subprocess.run(["curl", "-sS", "-m", "110", "-X", "POST", "-H", "content-type: application/json", "-d", json.dumps(body),
    "https://api.elevenlabs.io/v1/text-to-speech/CwhRBWXzGAHq8TQ4Fs17/with-timestamps?output_format=mp3_44100_128"], capture_output=True, text=True)
d = json.loads(r.stdout)
if "audio_base64" not in d: sys.exit(r.stdout[:600])
open("voice/raw.mp3", "wb").write(base64.b64decode(d["audio_base64"]))
a = d["alignment"]; words = []; cur = None
for c, s, e in zip(a["characters"], a["character_start_times_seconds"], a["character_end_times_seconds"]):
    if c.isspace(): cur = None; continue
    if cur is None: cur = {"w": "", "s": s, "e": e}; words.append(cur)
    cur["w"] += c; cur["e"] = e
json.dump(words, open("voice/words_raw.json", "w"), indent=0)
print(len(words), "words", words[-1])
