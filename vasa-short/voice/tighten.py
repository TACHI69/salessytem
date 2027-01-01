# Cap the pauses, speed up with pitch kept (atempo), write voice.wav (48k mono) + words.json on the final clock.
import json, subprocess, numpy as np, soundfile as sf
SP = 1.11
subprocess.run("ffmpeg -v error -y -i voice/raw.mp3 -ar 48000 -ac 1 voice/raw.wav", shell=True, check=True)
x, sr = sf.read("voice/raw.wav"); w = json.load(open("voice/words_raw.json"))
LONG = {"jogging.": .34, "wobbles.": .3, "dock.": .34, "ship.": .32, "metres.": .42, "punished.": .34, "Scandinavia.": .46, "back.": .3, "king.": .34}
out = []; words = []; pos = 0; t = 0.0; fade = int(.008 * sr)
def push(a, b):
    global t
    s = x[int(a * sr):int(b * sr)].copy()
    if len(s) > 2 * fade: s[:fade] *= np.linspace(0, 1, fade); s[-fade:] *= np.linspace(1, 0, fade)
    out.append(s); t += len(s) / sr
start = max(0, w[0]["s"] - .03); shift = -start
for i, k in enumerate(w):
    words.append({"w": k["w"], "s": k["s"] + shift, "e": k["e"] + shift})
    if i + 1 < len(w):
        gap = w[i + 1]["s"] - k["e"]
        cap = LONG.get(k["w"], .2) if k["w"][-1] in ".?" else .13
        if k["w"] == "ship." and i < 40: cap = .2
        if gap > cap + .03:
            cut = gap - cap; a = k["e"] + cap * .6
            push(start, a); start = a + cut; shift -= cut
push(start, len(x) / sr)
sf.write("voice/tight.wav", np.concatenate(out), sr)
subprocess.run(f"ffmpeg -v error -y -i voice/tight.wav -af atempo={SP} -ar 48000 -ac 1 voice/voice.wav", shell=True, check=True)
for k in words: k["s"] = round(k["s"] / SP, 3); k["e"] = round(k["e"] / SP, 3)
json.dump(words, open("voice/words.json", "w"), indent=0)
v, _ = sf.read("voice/voice.wav"); print("dur", len(v) / sr)
print(" ".join(f"{k['w']}@{k['s']:.2f}" for k in words))
