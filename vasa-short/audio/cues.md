# The Vasa, Stockholm 1628 - soundtrack cue sheet

All sound is original: synthesized in numpy/scipy by `sfx_gen.py` / `instruments.py`, placed by `sfx.py` / `music.py`, mixed by `mix.py`.
Voice = `voice/voice.wav`, gain only (no EQ, no compression, no pitch).

## Files
| file | content |
|---|---|
| `mix.wav` | final mix, 48 kHz, stereo, 24-bit, 3,297,600 samples = 68.700 s |
| `stem_voice.wav` / `stem_music.wav` / `stem_sfx.wav` | stems at mix gain (they sum to the mix before the master limiter) |

## Master loudness (own BS.1770-4 meter)
- Integrated **-15.0 LUFS**, true peak **-1.2 dBTP**, LRA 1.9 LU, max momentary -10.9 LUFS, max short-term -13.9 LUFS
- Stems: voice -15.2 LUFS, music -25.7 LUFS, sfx -30.2 LUFS (voice gain +5.79 dB, same gain on every stem)
- Master limiter (4x oversampled look-ahead, ceiling -1.2 dBTP): max gain reduction 4.06 dB, active (>0.1 dB) on 10.55 % of samples, >0.5 dB on 3.37 %

ffmpeg ebur128 cross-check:
```
Summary:
  Integrated loudness:
    I:         -15.0 LUFS
    Threshold: -25.1 LUFS
  Loudness range:
    LRA:         1.9 LU
    Threshold: -35.1 LUFS
    LRA low:   -16.0 LUFS
    LRA high:  -14.1 LUFS
  True peak:
    Peak:       -1.2 dBFS
```

## Voice on top: per-section loudness (LUFS, integrated per stem, at mix gain)
bed = music + sfx. margin = voice - bed (integrated over the section). speech median / p10 = median and 10th percentile of the 400 ms momentary margin (voice - bed) over windows centred on spoken words.

| section (shots) | time s | voice | music | sfx | bed | margin LU | speech median LU | speech p10 LU |
|---|---|---|---|---|---|---|---|---|
| hook | 0.00-3.43 | -14.8 | -24.3 | -30.0 | -23.3 | 8.5 | 7.7 | 3.5 |
| town | 3.43-8.13 | -14.6 | -25.1 | -37.8 | -24.9 | 10.3 | 10.4 | 6.7 |
| guns | 8.13-14.10 | -15.0 | -25.0 | -28.9 | -24.0 | 9.0 | 8.6 | 3.9 |
| captain | 14.10-16.85 | -16.0 | -27.0 | -36.2 | -26.6 | 10.5 | 9.9 | 2.8 |
| chase | 16.85-24.20 | -15.7 | -25.2 | -28.5 | -23.5 | 7.9 | 8.3 | 4.6 |
| leaning | 24.20-26.60 | -15.9 | -26.9 | -28.6 | -24.9 | 9.1 | 9.7 | 4.8 |
| relief | 26.60-28.60 | -13.9 | -25.4 | -44.0 | -25.4 | 11.4 | 12.2 | 8.0 |
| king | 28.60-30.90 | -16.1 | -26.6 | -28.6 | -25.0 | 9.0 | 9.8 | 1.0 |
| sailing | 30.90-34.90 | -14.6 | -24.6 | -32.9 | -24.0 | 9.4 | 8.8 | 5.8 |
| breeze | 34.90-39.30 | -14.9 | -26.9 | -27.0 | -24.7 | 9.8 | 8.3 | 4.6 |
| quiet | 39.30-43.20 | -15.6 | -29.6 | -31.4 | -28.2 | 12.5 | 12.7 | 7.5 |
| park | 43.20-51.00 | -15.5 | -26.5 | -35.5 | -26.0 | 10.5 | 9.9 | 5.5 |
| plan | 51.00-54.50 | -15.3 | -26.3 | -34.2 | -25.7 | 10.4 | 9.3 | 7.4 |
| court | 54.50-61.40 | -15.4 | -26.4 | -31.5 | -25.9 | 10.5 | 10.5 | 6.1 |
| raise | 61.40-64.40 | -14.2 | -25.2 | -31.4 | -24.2 | 10.0 | 10.1 | 4.7 |
| museum | 64.40-68.70 | -14.8 | -25.3 | -32.9 | -24.6 | 9.8 | 8.9 | 6.8 |

## Music map (original score, F major)
Music target per section, LU under the voice (after a -3 dB speech duck keyed from words.json): hook -9.5, town -10.5, guns -10.0, captain -11.0, chase -9.5, leaning -11.0, relief -11.5, king -10.5, sailing -10.0, breeze -12.0, quiet -14.0, park -11.0, plan -11.0, court -11.0, raise -11.0, museum -10.5. Applied section gains (dB): hook -10.4, town -7.3, guns -11.1, captain -9.6, chase -11.9, leaning -6.5, relief -9.0, king -8.9, sailing -10.9, breeze -7.9, quiet -7.6, park -9.6, plan -7.8, court -8.1, raise -7.9, museum -9.6.

Rides (music only, dB):  none

| time s | frame | music |
|---|---|---|
| 0.00 | 0 | theme V at a gallop under the sprinting sailors; button on the white flash |
| 4.13 | 124 | theme, light: fife + glockenspiel over tuba / horns |
| 8.13 | 244 | full band as the king orders more guns; big F chord + cymbal on 'magnificent' |
| 14.45 | 434 | tuba slips down by half steps on 'wobbles' |
| 15.30 | 459 | tiptoe pizzicato while the captain explains the test |
| 16.90 | 507 | chase, sprint 1: theme at 263 bpm, up 0 semitones |
| 20.16 | 605 | chase, sprint 2: theme at 263 bpm, up 2 semitones |
| 22.12 | 664 | chase, sprint 3: theme at 263 bpm, up 4 semitones |
| 24.20 | 726 | snare roll into one diminished stab on 'stop', then nothing |
| 26.62 | 799 | warm F chord on 'Luckily' |
| 28.11 | 843 | three sinking tuba notes on 'Unluckily' |
| 28.85 | 866 | stern D minor brass for the king's letters |
| 31.00 | 930 | theme with horns: flags, guns, a cheering crowd |
| 34.95 | 1048 | the band is gone; a pad darkens with each breeze |
| 40.30 | 1209 | one soft D minor chord, two vibraphone notes - respectful |
| 43.40 | 1302 | music-box waltz; from 'Now lean' the last note of every bar goes sour; glock run down into the thump |
| 51.15 | 1534 | pizzicato climbs for the heavy top, tumbles down to the few stones |
| 54.75 | 1642 | sly D minor pizzicato + brushes |
| 59.06 | 1772 | tiny royal fanfare chord on 'The king' |
| 60.15 | 1804 | four-note shrug (tuba) |
| 61.50 | 1845 | horns swell F - Bb - C as the hull rises |
| 64.53 | 1936 | theme comes home, warm |
| 67.95 | 2038 | button after 'It's indoors.' |

## SFX events
Level convention: every EVENT has a naive level (LU vs the voice stem, as the event's max momentary loudness); applied = naive - 6 dB (standard mix rule) + distance/intensity offsets. BEDS are integrated loudness, not reduced. 'mix LUFS' = the event's max momentary loudness in the final mix (voice stem = -15.2 LUFS integrated). 

| # | time s | frame | cue | what | naive LU | applied LU | mix LUFS | pan |
|---|---|---|---|---|---|---|---|---|
| 1 | 0.000 | 0.0 | amb_harbour (bed, integrated) | harbour air: breeze, water, gulls, flags (shots 1-10) | -30 | -30.0 | -45.2 | +0.00 |
| 2 | 0.000 | 0.0 | running | 60 boots on the planks: hook: thirty sailors sprinting across the deck | -9 | -15.0 | -30.2 | +0.00 |
| 3 | 0.900 | 27.0 | hull_creak | the whole hull creaks as it heels | -13 | -19.0 | -35.4 | +0.00 |
| 4 | 2.400 | 72.0 | hull_creak | the whole hull creaks as it heels | -12 | -18.0 | -34.4 | +0.00 |
| 5 | 2.533 | 76.0 | whoosh_cam | camera down to the deck | -12 | -18.0 | -33.2 | +0.00 |
| 6 | 3.433 | 103.0 | flash_whoosh | swell into the white flash | -6 | -12.0 | -27.2 | +0.00 |
| 7 | 5.000 | 150.0 | hull_hammer | shipyard hammering | -16 | -22.0 | -37.5 | +0.00 |
| 8 | 6.833 | 205.0 | whoosh_cam | camera tilt up the hull | -12 | -18.0 | -33.2 | +0.00 |
| 9 | 8.600 | 258.0 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | -0.50 |
| 10 | 8.750 | 262.5 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | -0.42 |
| 11 | 8.770 | 263.1 | gun_rumble | gun rolls out | -12 | -18.0 | -33.2 | -0.50 |
| 12 | 8.900 | 267.0 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | -0.34 |
| 13 | 9.050 | 271.5 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | -0.26 |
| 14 | 9.070 | 272.1 | gun_rumble | gun rolls out | -12 | -18.0 | -33.2 | -0.34 |
| 15 | 9.200 | 276.0 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | -0.18 |
| 16 | 9.350 | 280.5 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | -0.10 |
| 17 | 9.370 | 281.1 | gun_rumble | gun rolls out | -12 | -18.0 | -33.2 | -0.18 |
| 18 | 9.467 | 284.0 | whoosh_cam | camera along the guns | -12 | -18.0 | -33.2 | +0.00 |
| 19 | 9.500 | 285.0 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | -0.02 |
| 20 | 9.650 | 289.5 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | +0.06 |
| 21 | 9.670 | 290.1 | gun_rumble | gun rolls out | -12 | -18.0 | -33.2 | -0.02 |
| 22 | 9.800 | 294.0 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | +0.14 |
| 23 | 9.950 | 298.5 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | +0.22 |
| 24 | 9.970 | 299.1 | gun_rumble | gun rolls out | -12 | -18.0 | -33.2 | +0.14 |
| 25 | 10.100 | 303.0 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | +0.30 |
| 26 | 10.250 | 307.5 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | +0.38 |
| 27 | 10.270 | 308.1 | gun_rumble | gun rolls out | -12 | -18.0 | -33.2 | +0.30 |
| 28 | 10.400 | 312.0 | port_lid | gun-port lid swings up | -12 | -18.0 | -33.2 | +0.46 |
| 29 | 10.570 | 317.1 | gun_rumble | gun rolls out | -12 | -18.0 | -33.2 | +0.46 |
| 30 | 11.050 | 331.5 | gleam | gold gleam | -17 | -23.0 | -38.2 | +0.00 |
| 31 | 11.933 | 358.0 | whoosh_cam | camera to the lion | -12 | -18.0 | -33.2 | +0.00 |
| 32 | 11.983 | 359.5 | gleam | gold gleam | -17 | -23.0 | -38.2 | +0.00 |
| 33 | 14.033 | 421.0 | whoosh_cam | camera to the wobble | -12 | -18.0 | -33.2 | +0.00 |
| 34 | 14.200 | 426.0 | hull_creak | the whole hull creaks as it heels | -10 | -16.0 | -32.3 | +0.00 |
| 35 | 16.420 | 492.6 | bosun_whistle | the captain's whistle | -12 | -18.0 | -33.2 | +0.00 |
| 36 | 16.900 | 507.0 | running | 60 boots on the planks: sprint 1 | -8 | -14.0 | -29.2 | +0.00 |
| 37 | 18.950 | 568.5 | whoas | a few sailors: 'whoa!' | -13 | -19.0 | -34.4 | +0.00 |
| 38 | 19.200 | 576.0 | hull_creak | the whole hull creaks as it heels | -7 | -13.0 | -29.3 | +0.00 |
| 39 | 19.500 | 585.0 | slosh | harbour water slaps the hull | -16 | -22.0 | -37.7 | +0.00 |
| 40 | 20.160 | 604.8 | running | 60 boots on the planks: sprint 2 | -7 | -13.0 | -28.2 | +0.00 |
| 41 | 21.300 | 639.0 | hull_creak | the whole hull creaks as it heels | -6 | -12.0 | -28.3 | +0.00 |
| 42 | 21.600 | 648.0 | slosh | harbour water slaps the hull | -16 | -22.0 | -37.7 | +0.00 |
| 43 | 22.120 | 663.6 | running | 60 boots on the planks: sprint 3 | -6 | -12.0 | -27.2 | +0.00 |
| 44 | 22.900 | 687.0 | hull_creak | the whole hull creaks as it heels | -6 | -12.0 | -28.4 | +0.00 |
| 45 | 23.050 | 691.5 | whoas | more sailors: 'whoa!' | -11 | -17.0 | -32.4 | +0.00 |
| 46 | 24.067 | 722.0 | whoosh_cam | camera push to the admiral | -12 | -18.0 | -33.2 | +0.00 |
| 47 | 24.200 | 726.0 | shout_burst | the admiral's shout: air burst | -5 | -11.0 | -26.2 | +0.00 |
| 48 | 24.750 | 742.5 | hull_creak | the whole hull creaks as it heels | -4 | -10.0 | -26.4 | +0.00 |
| 49 | 25.000 | 750.0 | slosh | harbour water slaps the hull | -16 | -22.0 | -37.7 | +0.00 |
| 50 | 28.600 | 858.0 | amb_camp (bed, integrated) | evening in the king's camp | -29 | -29.0 | -44.2 | +0.00 |
| 51 | 28.600 | 858.0 | whoosh_xfade | crossfade | -13 | -19.0 | -34.2 | +0.00 |
| 52 | 29.767 | 893.0 | whoosh_cam | camera to the king | -12 | -18.0 | -33.2 | +0.00 |
| 53 | 29.850 | 895.5 | stamp | the king stamps his foot | -9 | -15.0 | -30.2 | +0.00 |
| 54 | 30.100 | 903.0 | stamp | the king stamps his foot | -8 | -14.0 | -29.2 | +0.00 |
| 55 | 30.350 | 910.5 | stamp | the king stamps his foot | -7 | -13.0 | -28.2 | +0.00 |
| 56 | 30.900 | 927.0 | amb_sail (bed, integrated) | open water: breeze, sea, sails and flags | -27 | -27.0 | -42.2 | +0.00 |
| 57 | 30.967 | 929.0 | whoosh_xfade | crossfade | -13 | -19.0 | -34.2 | +0.00 |
| 58 | 31.900 | 957.0 | crowd_cheer | Stockholm cheers the ship out | -9 | -15.0 | -30.4 | +0.00 |
| 59 | 32.100 | 963.0 | flag_snap | flag snapping | -11 | -17.0 | -32.2 | +0.20 |
| 60 | 33.467 | 1004.0 | whoosh_cam | camera to the crowd | -12 | -18.0 | -33.2 | +0.00 |
| 61 | 35.000 | 1050.0 | hull_creak | the whole hull creaks as it heels | -8 | -14.0 | -30.3 | +0.00 |
| 62 | 35.300 | 1059.0 | breeze_1 | a breeze | -7 | -13.0 | -28.2 | +0.00 |
| 63 | 37.900 | 1137.0 | hull_creak | the whole hull creaks as it heels | -5 | -11.0 | -27.3 | +0.00 |
| 64 | 38.200 | 1146.0 | breeze_2 | a second breeze | -5 | -11.0 | -26.2 | +0.00 |
| 65 | 39.200 | 1176.0 | amb_sea (bed, integrated) | sea after the sinking: lapping, bubbles | -23 | -23.0 | -38.2 | +0.00 |
| 66 | 39.300 | 1179.0 | sea_in | the sea comes in at the gun ports | -3 | -9.0 | -24.2 | +0.00 |
| 67 | 39.900 | 1197.0 | sea_in | more water | -9 | -15.0 | -30.2 | +0.00 |
| 68 | 41.000 | 1230.0 | bubbles | bubbles round the mastheads | -15 | -21.0 | -36.2 | +0.00 |
| 69 | 41.067 | 1232.0 | whoosh_xfade | crossfade | -13 | -19.0 | -34.2 | +0.00 |
| 70 | 43.300 | 1299.0 | amb_park (bed, integrated) | park at golden hour | -29 | -29.0 | -44.2 | +0.00 |
| 71 | 43.333 | 1300.0 | whoosh_xfade | crossfade | -13 | -19.0 | -34.2 | +0.00 |
| 72 | 47.100 | 1413.0 | wobble_step | the parent's feet shuffle | -18 | -24.0 | -39.2 | +0.00 |
| 73 | 48.400 | 1452.0 | wobble_step | the parent's feet shuffle | -16 | -22.0 | -37.2 | +0.00 |
| 74 | 49.400 | 1482.0 | wobble_step | the parent's feet shuffle | -14 | -20.0 | -35.2 | +0.00 |
| 75 | 49.750 | 1492.5 | park_whoa | 'whoa!' | -10 | -16.0 | -31.2 | +0.00 |
| 76 | 50.740 | 1522.2 | thump | both land on the grass | -4 | -10.0 | -25.2 | +0.00 |
| 77 | 50.800 | 1524.0 | oof | 'oof' | -10 | -16.0 | -31.2 | +0.00 |
| 78 | 51.067 | 1532.0 | whoosh_xfade | crossfade | -13 | -19.0 | -34.2 | +0.00 |
| 79 | 51.867 | 1556.0 | whoosh_cam | camera up the drawing | -12 | -18.0 | -33.2 | +0.00 |
| 80 | 51.950 | 1558.5 | drawing | weights on the drawing: two heavy, two tiny | -11 | -17.0 | -32.2 | +0.00 |
| 81 | 52.200 | 1566.0 | drawing | weights on the drawing: two heavy, two tiny | -11 | -17.0 | -32.2 | +0.00 |
| 82 | 53.000 | 1590.0 | whoosh_cam | camera down the drawing | -12 | -18.0 | -33.2 | +0.00 |
| 83 | 53.950 | 1618.5 | drawing | weights on the drawing: two heavy, two tiny | -17 | -23.0 | -38.2 | +0.00 |
| 84 | 54.100 | 1623.0 | drawing | weights on the drawing: two heavy, two tiny | -17 | -23.0 | -38.2 | +0.00 |
| 85 | 54.400 | 1632.0 | amb_room (bed, integrated) | court room tone | -36 | -36.0 | -51.2 | +0.00 |
| 86 | 54.600 | 1638.0 | whoosh_xfade | crossfade | -13 | -19.0 | -34.2 | +0.00 |
| 87 | 54.700 | 1641.0 | gavel | gavel on the bench | -8 | -14.0 | -29.2 | +0.00 |
| 88 | 54.920 | 1647.6 | gavel | gavel on the bench | -8 | -14.0 | -29.2 | +0.00 |
| 89 | 55.833 | 1675.0 | whoosh_cam | camera to the builders | -12 | -18.0 | -33.2 | +0.00 |
| 90 | 57.950 | 1738.5 | gasp | the room murmurs | -15 | -21.0 | -36.4 | +0.00 |
| 91 | 58.767 | 1763.0 | whoosh_cam | camera to the portrait | -12 | -18.0 | -33.2 | +0.00 |
| 92 | 61.400 | 1842.0 | amb_1961 (bed, integrated) | harbour, 1961: water pouring off the hull | -22 | -22.0 | -37.2 | +0.00 |
| 93 | 61.500 | 1845.0 | whoosh_xfade | crossfade | -13 | -19.0 | -34.2 | +0.00 |
| 94 | 61.700 | 1851.0 | cable_groan | lifting cables groan | -11 | -17.0 | -32.2 | -0.30 |
| 95 | 62.600 | 1878.0 | hull_up | hull breaks the surface, water pours off | -9 | -15.0 | -30.2 | +0.00 |
| 96 | 63.400 | 1902.0 | crew_cheer | the salvage crew cheers | -12 | -18.0 | -33.4 | +0.00 |
| 97 | 64.500 | 1935.0 | museum_murmur | visitors in a big hall | -13 | -19.0 | -34.5 | +0.00 |
| 98 | 64.500 | 1935.0 | whoosh_xfade | crossfade | -13 | -19.0 | -34.2 | +0.00 |
| 99 | 65.300 | 1959.0 | camera | camera shutter | -17 | -23.0 | -38.2 | -0.40 |
| 100 | 66.300 | 1989.0 | camera | camera shutter | -17 | -23.0 | -38.2 | +0.50 |
| 101 | 67.000 | 2010.0 | camera | camera shutter | -17 | -23.0 | -38.2 | +0.10 |
| 102 | 67.133 | 2014.0 | whoosh_cam | camera reveal: indoors | -12 | -18.0 | -33.2 | +0.00 |
| 103 | 67.750 | 2032.5 | camera | camera shutter | -17 | -23.0 | -38.2 | -0.20 |
