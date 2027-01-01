#!/bin/bash
# joins the segments and lays the mix under them -> out/vasa_2k.mp4
cd "$(dirname "$0")/.." && python3 scripts/segments.py | sed "s#.*#file 'seg/&.mp4'#" > out/list.txt
ffmpeg -v error -y -f concat -safe 0 -i out/list.txt -i audio/mix.wav -map 0:v:0 -map 1:a:0 -c:v copy -c:a aac -b:a 320k -ar 48000 -movflags +faststart -t 68.7 out/vasa_2k.mp4
ffprobe -v error -count_packets -show_entries stream=codec_name,width,height,r_frame_rate,nb_read_packets,duration -of csv out/vasa_2k.mp4
