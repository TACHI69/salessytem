# Picture timeline mirrored from src/videos/vasa/story.ts: shots, runs across the deck, heel, splash.
import json

FPS = 30
TOTAL = 2061
DUR = TOTAL / FPS            # 68.7 s exactly
fr = lambda f: f / FPS
FLASH = fr(103)
XF = [858, 929, 1232, 1300, 1532, 1638, 1845, 1935]      # crossfades (place / time changes)
SHOUT, DUNK, TOPPLE = 24.2, 39.3, 50.35
CUT = {k: fr(v) for k, v in dict(hook=0, town=103, king=161, guns=244, carve=330, magn=381, wobble=421, captain=455, run1=503, lean1=576,
       run2=604, lean2=639, run3=663, admiral=695, lean3=744, relief=799, camp=858, sail=929, flags=963, ports=981, crowd=1004,
       breeze=1046, sea=1170, wide=1204, masts=1232, park=1300, plan=1532, court=1638, builders=1675, approved=1724, portrait=1763,
       shrug=1800, raise_=1845, museum=1935, indoors=2014).items()}


def words(path):
    return json.load(open(path, encoding="utf-8"))
