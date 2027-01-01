# Thirty men, one jog (Vasa, Stockholm 1628)

An original 68.7 s vertical cartoon short. Story, characters, drawings, music and effects are our own.

## Facts used, with sources

| In the film | Source |
|---|---|
| Thirty men ran back and forth across the deck at the quay; stopped after about three runs because the ship rolled so badly; admiral (Klas Fleming) and captain (Söfring Hansson) present | [Vasa Museum: the inquest](https://www.vasamuseet.se/en/vasa-history/inquest), [Discover](https://www.discovermagazine.com/the-vasa-warship-sank-after-only-25-minutes-of-sailing-taking-30-lives-with-47131), [The Past](https://the-past.com/shorts/ideas/back-to-the-drawing-board-vasa/) |
| 64 guns on two full gun decks, rich carvings | [The Past](https://the-past.com/shorts/ideas/back-to-the-drawing-board-vasa/), [Irish Times](https://www.irishtimes.com/world/europe/2023/05/16/the-vasa-was-one-of-the-most-powerful-ships-in-the-world-for-about-20-minutes) |
| The king was abroad (Prussia) and pressed for the ship to sail | [Wikipedia: Vasa](https://en.wikipedia.org/wiki/Vasa_(ship)) |
| First gust heeled her, she recovered; the second put the open lower gun ports under; about 1,300 m sailed; large crowd | [Vasa Museum: the disaster](https://www.vasamuseet.se/en/vasa-history/disaster) |
| Too much weight high up, too little ballast | [SimScale](https://www.simscale.com/blog/vasa-ship-sank/), [Mary Rose Trust](https://maryrose.org/the-tale-of-two-ships-vasa-lost-on-her-maiden-voyage/) |
| The inquiry punished nobody; the builders had followed dimensions the king approved | [Vasa Museum: the inquiry](https://www.vasamuseet.se/besok/audioguide/audioguide-english/textversion/8.-the-inquiry) |
| Raised 24 April 1961 (333 years later), between two pontoons with cables under the hull | [Vasa Museum: salvage](https://www.vasamuseet.se/en/vasa-history/salvage) |
| Most visited museum in Scandinavia | [Wikipedia: Vasa Museum](https://en.wikipedia.org/wiki/Vasa_Museum) |

These pages were read through search summaries (the sites themselves could not be opened from the build machine), so check
any line you plan to quote word for word. About thirty people died, so the sinking carries no joke, no cries and no people in the water.

Simplified on purpose: the town, the figures and the ship's carvings are cartoon versions. The king's crown was not daily wear.

## Voice-over

Thirty men proved this warship could sink, just by jogging. Stockholm, 1628. The King of Sweden wants the scariest ship in the Baltic. So he orders sixty-four guns, on two whole decks, and covers the rest in carvings. It looks magnificent. It also wobbles. So the captain runs a test. Thirty sailors sprint from one side to the other. The ship leans. They sprint back. It leans more. They sprint again, and the admiral shouts stop, before it tips over at the dock. Luckily, now they knew. Unluckily, the king was abroad, and he wanted his ship. So she sailed. Flags up, gun ports open, a huge crowd watching. A breeze pushed her over. She stood back up. A second breeze pushed her over, and the sea came in through the gun ports. She had travelled thirteen hundred metres. Think of a kid on your shoulders. Standing still, you're fine. Now lean. All that weight up high wants to keep going, and your feet can't pull it back. Vasa had too much ship up top, and too little weight down below. At the inquiry, the builders said they'd followed the plans. And who approved the plans? The king. So nobody was punished. Three hundred and thirty-three years later, they pulled her back up. Today she's the most visited museum in Scandinavia. It's indoors.

## Rebuild

1. `npm install`; Python with numpy and scipy
2. Voice: `python voice/make_voice.py` then `python voice/tighten.py` (or keep `voice/voice.wav` + `voice/words.json`)
3. Sound: `python audio/mix.py` -> `audio/mix.wav`, `audio/cues.md`
4. Look checks: `node scripts/stills.mjs out/a_ 90,520 0.5`
5. Picture: `npx remotion bundle src/index.tsx --out-dir out/bundle`, `bash scripts/render_all.sh`, then `bash scripts/finish.sh`
