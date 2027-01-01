#!/bin/bash
# renders every missing segment, four browsers at a time
cd "$(dirname "$0")/.."
python3 scripts/segments.py | while read r; do [ -f "out/seg/$r.mp4" ] || echo "$r"; done | CONC=1 xargs -P "${P:-4}" -n 1 bash scripts/render.sh
