# What depth takes from you: voiceover script

Total length 60 s. Delivery: calm, low, unhurried, documentary tone. A small pause before each depth change.
Suggested voice: George (ElevenLabs, warm storyteller). About 2.2 words per second leaves room to breathe.

Record or generate one clip per shot. Start each clip at the "VO starts" time below (about 0.6 s after the shot begins, when the on-screen line has finished appearing). Every clip must end before the "must end by" time, which is when the next depth transition starts flooding the frame.

| # | Shot window | VO starts | Must end by | On-screen line | Voiceover |
|---|---|---|---|---|---|
| 1 | 0 to 6 s | 0.8 s | 5.0 s | Start at the surface | "Start at the surface. Light, air and sound are all normal here." |
| 2 | 6 to 14 s | 6.8 s | 13.0 s | Red goes first | "By ten meters, red is gone. Orange and yellow follow close behind." |
| 3 | 14 to 23 s | 14.8 s | 22.0 s | Air gets heavy | "At thirty meters, every breath is four times as dense. The same air, squeezed small." |
| 4 | 23 to 31 s | 23.8 s | 30.0 s | Thinking slows | "Near forty, nitrogen starts to cloud your thinking. You feel fine, but you are not." |
| 5 | 31 to 39 s | 31.8 s | 38.0 s | Sound has no direction | "At a hundred meters, only blue remains. Sound comes from everywhere at once." |
| 6 | 39 to 47 s | 39.8 s | 46.0 s | The last light | "By two hundred, almost no sunlight is left. Your torch is all you have." |
| 7 | 47 to 55 s | 47.8 s | 54.0 s | Whales see with sound | "A sperm whale needs no light. It clicks, and sees the dark through sound." |
| 8 | 55 to 60 s | 55.8 s | 59.5 s | 100 times the pressure | "A thousand meters. A hundred times the pressure." |

Word count: about 105 words.

## Facts behind each line (all standard, rounded)

- **Red gone by about 10 m:** water absorbs red light first, roughly 90 percent or more of it within 10 m. Orange and yellow follow over the next 20 to 30 m. Blue light lasts longest.
- **Pressure:** the surface is 1 atmosphere and each 10 m of seawater adds about 1 more. So 30 m is about 4 atm, 100 m is about 11 atm, and 1,000 m is about 101 atm.
- **Air four times as dense at 30 m:** gas density rises in proportion to pressure, so at 4 atm the same breath contains about four times as much air.
- **Nitrogen narcosis:** impairment typically begins somewhere between 30 and 40 m on air. Divers often feel fine while their judgement slips. 40 m is the usual recreational depth limit.
- **Sound underwater:** it travels about four times faster than in air, which shrinks the timing difference between your two ears, so it is very hard to tell where a sound comes from.
- **Sunlight:** almost none remains below about 200 m. Below about 1,000 m there is none.
- **Sperm whales:** they dive past 1,000 m and hunt using powerful echolocation clicks. They find prey by sound, not sight.

## Timing note

If your recording runs long or short, edit the timing constants in the `SHOTS` block at the top of `index.html`, then re-render. Everything, including the sound cue list in `EVENTS`, follows from those numbers.
