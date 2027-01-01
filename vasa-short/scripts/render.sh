#!/bin/bash
# bash scripts/render.sh a-b [a-b ...]   2K segments out/seg/<a>-<b>.mp4 (bundle first: npx remotion bundle src/index.tsx --out-dir out/bundle)
cd "$(dirname "$0")/.." && mkdir -p out/seg
for r in "$@"; do
  npx remotion render out/bundle VasaShort "out/seg/$r.mp4" --frames="$r" --codec h264 --crf 16 --scale 1.3333333333333333 --muted --concurrency "${CONC:-3}" --gl=swangle \
    --browser-executable "${CHROME:-/opt/pw-browsers/chromium}" --timeout 180000 --log "${LOG:-error}" && echo "done $r $(date +%T)"
done
