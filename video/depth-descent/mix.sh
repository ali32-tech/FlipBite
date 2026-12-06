#!/usr/bin/env bash
# Mix voiceover + music + synthesised sonar clicks and drone into one 60 s track,
# then mux it onto the silent videos.
# usage: ./mix.sh AUDIO_DIR OUT_DIR
#   AUDIO_DIR holds vo1.mp3 ... vo8.mp3 and music.mp3
#   OUT_DIR   holds depth-descent.mp4 and depth-descent-vertical.mp4 (silent); writes *-sound.mp4 + soundtrack.m4a
set -euo pipefail
A="${1:?audio dir}"; O="${2:?out dir}"

# when each voice line starts (seconds). Shot windows: 0,6,14,23,31,39,47,55
S=(0.5 6.7 14.5 23.4 31.7 39.7 47.7 55.4)
# sonar click times = shot 7 start (47) + CLICKS from index.html
CLICKS=(47.9 48.2 48.5 50.2 50.5 50.8 52.3 52.6 52.9)
ms() { awk -v s="$1" 'BEGIN{printf "%d", s*1000}'; }

INPUTS=(-i "$A/music.mp3")
for i in 1 2 3 4 5 6 7 8; do INPUTS+=(-i "$A/vo$i.mp3"); done
# generated sources as real inputs (inside the graph they get cut short): 9 drone, 10 click noise, 11 deep hit
INPUTS+=(-f lavfi -t 20 -i "aevalsrc='0.5*sin(2*PI*41*t)+0.35*sin(2*PI*61.7*t)':d=20:s=44100")
INPUTS+=(-f lavfi -t 0.08 -i "anoisesrc=d=0.08:c=white:a=0.9:sample_rate=44100")
INPUTS+=(-f lavfi -t 3 -i "sine=f=38:d=3:sample_rate=44100")

F=""
# ---- voice bus
for i in 1 2 3 4 5 6 7 8; do
  d=$(ms "${S[$((i-1))]}")
  F+="[$i:a]aformat=channel_layouts=stereo,adelay=${d}|${d}[v$i];"
done
F+="[v1][v2][v3][v4][v5][v6][v7][v8]amix=inputs=8:normalize=0:duration=longest,"
F+="highpass=f=70,acompressor=threshold=-26dB:ratio=3:attack=5:release=150:makeup=7dB,"
F+="aecho=0.8:0.4:70:0.22,volume=${VO_DB:-3}dB,apad=whole_dur=60[vo];"
F+="[vo]asplit=2[vomix][vosc];"

# ---- music bed: the generated track fades out after ~45 s, so a low drone takes over there
F+="[0:a]aformat=channel_layouts=stereo,volume=-19.5dB,atrim=0:60,asetpts=PTS-STARTPTS[mus];"
F+="[9:a]tremolo=f=0.17:d=0.45,volume=-17dB,"
F+="afade=t=in:st=0:d=5,aformat=channel_layouts=stereo,adelay=41000|41000,apad=whole_dur=60,atrim=0:60[drone];"
F+="[mus][drone]amix=inputs=2:normalize=0:duration=longest[bed];"
# duck the bed whenever the voice speaks
F+="[bed][vosc]sidechaincompress=threshold=0.006:ratio=10:attack=30:release=600:makeup=1[bedd];"

# ---- sonar clicks (whale scene) and the deep hit at 1000 m
F+="[10:a]bandpass=f=3200:width_type=h:w=2600,"
F+="afade=t=out:st=0.005:d=0.07,volume=-18dB,aformat=channel_layouts=stereo,asplit=${#CLICKS[@]}"
for k in "${!CLICKS[@]}"; do F+="[c$k]"; done
F+=";"
for k in "${!CLICKS[@]}"; do
  d=$(ms "${CLICKS[$k]}")
  F+="[c$k]adelay=${d}|${d},apad=whole_dur=60,atrim=0:60[cd$k];"
done
for k in "${!CLICKS[@]}"; do F+="[cd$k]"; done
F+="amix=inputs=${#CLICKS[@]}:normalize=0,aecho=0.8:0.5:120|260:0.35|0.2[clicks];"
F+="[11:a]afade=t=in:st=0:d=0.05,afade=t=out:st=0.2:d=2.8,volume=-24dB,"
F+="aformat=channel_layouts=stereo,adelay=55000|55000,apad=whole_dur=60,atrim=0:60[hit];"

# ---- final mix
F+="[bedd][clicks][hit]amix=inputs=3:normalize=0:duration=first[nonvo];"
F+="[vomix]asplit=2[vm1][vm2];[nonvo]asplit=2[nv1][nv2];"
F+="[vm1][nv1]amix=inputs=2:normalize=0:duration=first,"
F+="afade=t=out:st=59.2:d=0.8,${LOUD:-loudnorm=I=-16:TP=-1.5:LRA=9,}atrim=0:60[out]"

STEM="${STEMS:-$(mktemp -d)}"
ffmpeg -hide_banner -loglevel error -y "${INPUTS[@]}" -filter_complex "$F" \
  -map "[out]" -t 60 -c:a aac -b:a 192k "$O/soundtrack.m4a" \
  -map "[vm2]" -t 60 "$STEM/voice.wav" -map "[nv2]" -t 60 "$STEM/rest.wav"

for v in depth-descent depth-descent-vertical; do
  ffmpeg -hide_banner -loglevel error -y -i "$O/$v.mp4" -i "$O/soundtrack.m4a" \
    -map 0:v -map 1:a -c:v copy -c:a copy -shortest -movflags +faststart "$O/$v-sound.mp4"
  echo "wrote $O/$v-sound.mp4"
done
