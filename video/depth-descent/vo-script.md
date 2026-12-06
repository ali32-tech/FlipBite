# What depth takes from you: voiceover script

Total length 60 s. Delivery: low, ominous, slow-burn documentary tone, with two whispered moments.
Voice used: Callum (ElevenLabs, voice id N2lVS1w4EtoT3dr4eOWO), model eleven_v4 with audio tags `[deep voice] [ominous]`. Music: ElevenLabs eleven_music_v2_5, dark ambient bed, mixed low and ducked under the voice. A synthesised low drone (after the music fades), nine sonar clicks and a deep hit at 55 s are added by `mix.sh`.

Record or generate one clip per shot. Each clip starts at the "VO starts" time below, after the on-screen line has appeared (`mix.sh` places them). Every clip must end before the "must end by" time, which is when the next depth transition starts flooding the frame.

| # | Shot window | VO starts | Must end by | On-screen line | Voiceover |
|---|---|---|---|---|---|
| 1 | 0 to 6 s | 0.5 s | 5.0 s | Let's go down | "[deep voice] [ominous] A sperm whale lives where the pressure would crush you. [whispers] Let's go down." |
| 2 | 6 to 14 s | 6.7 s | 13.0 s | Red goes first | "[deep voice] [ominous] By ten meters, red is gone. Orange and yellow follow." |
| 3 | 14 to 23 s | 14.5 s | 22.0 s | Air gets heavy | "[deep voice] [ominous] At thirty meters, every breath is four times as dense. The same air, squeezed small." |
| 4 | 23 to 31 s | 23.4 s | 30.0 s | Thinking slows | "[deep voice] [ominous] Near forty, nitrogen clouds your thinking. [whispers] You feel fine… but you are not." |
| 5 | 31 to 39 s | 31.7 s | 38.0 s | Sound has no direction | "[deep voice] [ominous] At a hundred meters, only blue remains. Sound comes from everywhere at once." |
| 6 | 39 to 47 s | 39.7 s | 46.0 s | The last light | "[deep voice] [ominous] By two hundred, the sunlight is almost gone. [whispers] Your torch is all you have." |
| 7 | 47 to 55 s | 47.7 s | 54.0 s | Whales see with sound | "[deep voice] [ominous] A sperm whale needs no light. It clicks… and sees the dark through sound." |
| 8 | 55 to 60 s | 55.4 s | 59.5 s | 100 times the pressure | "[deep voice] [dramatically] A thousand meters. A hundred times the pressure." |

Word count: about 100 words. Spoken lengths: 5.3, 5.2, 7.5, 7.0, 6.7, 6.2, 6.5 and 4.4 s.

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
