# What depth takes from you: voiceover script (fast cut)

Total length 41.2 s. Short, simple sentences; a curious, deep documentary tone.
Voice: Magellan, Deep Documentary Narrator (ElevenLabs voice id CJlEMfhTiz6ruIfdcWB8), model eleven_v4, every line
prompted as `[deep voice] [curious] <line>`, one take each.
Music: ElevenLabs eleven_music_v2_5, light and wondrous bed (glassy bells, soft piano, airy pads), ducked under the voice.
`mix.sh` adds nine synthesised sonar clicks in the whale shot (on "clicks" and "sound") and a soft low hit at 1,000 m.

| # | Shot | Voice starts | Line |
|---|---|---|---|
| 1 | 0.0 to 5.1 s | 0.12 s | "A sperm whale dives where the pressure would crush you. Let's follow it down." |
| 2 | 5.1 to 8.4 s | 5.30 s | "Ten meters. Red light is already gone." |
| 3 | 8.4 to 13.0 s | 8.60 s | "Thirty meters. Every breath holds four times more air." |
| 4 | 13.0 to 18.9 s | 13.25 s | "Forty meters. Nitrogen fogs your brain. You feel fine. You're not." |
| 5 | 18.9 to 24.2 s | 19.11 s | "A hundred meters. Only blue is left. Sound comes from everywhere." |
| 6 | 24.2 to 29.3 s | 24.41 s | "Two hundred meters. The sun is gone. Your torch is all you have." |
| 7 | 29.3 to 34.0 s | 29.48 s | "The whale doesn't need light. It clicks, and sees with sound." |
| 8 | 34.0 to 41.2 s | 34.19 s | "A thousand meters. A hundred times the pressure. And for the whale, this is home." |

## How the edit is built

1. `build_timeline.py RAW_DIR OUT_DIR` takes raw1.mp3 to raw8.mp3 from ElevenLabs, finds the silences with ffmpeg,
   shortens every pause inside a line to 0.16 s, trims the head and tail, and writes vo1.wav to vo8.wav.
2. It shifts the ElevenLabs word timings in `words.json` by the same cuts, then writes `timeline.js`
   (shot windows, spoken captions, sonar clicks) for `index.html` and `timeline.env` for `mix.sh`.
3. Each shot is as long as its line plus a short lead and tail, so the picture moves on as soon as the voice does.
4. Captions show two to four words at a time with the spoken word in amber. In the 9:16 version they sit at
   y = 800 of 1920, centred, inside the YouTube Shorts safe area: clear of the top bar, the like/comment/share
   buttons on the right and the title and description at the bottom. Diagrams sit between y = 950 and 1400
   and end before x = 860.

To change a line: regenerate it, save it as rawN.mp3, update its word timings in `words.json`, run
`build_timeline.py`, re-render, then run `mix.sh`.

## Facts behind each line (all standard, rounded)

- **Red gone by about 10 m:** water absorbs red light first, most of it within the first 10 m. Blue lasts longest.
- **Pressure:** 1 atmosphere at the surface plus about 1 more for every 10 m of seawater: 4 atm at 30 m, 11 atm at 100 m, 101 atm at 1,000 m.
- **Four times more air per breath at 30 m:** gas density rises with pressure, so the same lungful holds about four times as much air.
- **Nitrogen narcosis:** usually starts between 30 and 40 m on air; divers often feel fine while judgement slips. 40 m is the usual recreational limit.
- **Sound underwater:** it travels about four times faster than in air, so it is very hard to tell where it comes from.
- **Sunlight:** almost none remains below about 200 m.
- **Sperm whales:** they dive past 1,000 m and hunt with echolocation clicks.
