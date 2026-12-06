"""Tighten the voice lines and build the edit timeline.

usage: python3 -I build_timeline.py RAW_DIR OUT_DIR
  RAW_DIR  raw1.mp3 ... raw8.mp3 straight from ElevenLabs
  OUT_DIR  gets vo1.wav ... vo8.wav (pauses shortened)
Writes timeline.js (read by index.html) and timeline.env (read by mix.sh)
next to this script. Word timings come from words.json (ElevenLabs alignment).
"""
import json, os, re, subprocess, sys

HERE = os.path.dirname(os.path.abspath(__file__))
RAW, OUT = sys.argv[1], sys.argv[2]
os.makedirs(OUT, exist_ok=True)

GAP = 0.16        # longest pause kept inside a line (s)
HEAD, TAIL = 0.03, 0.10   # silence kept before the first / after the last sound
LEAD = [0.12, .22, .22, .22, .22, .22, .22, .22]   # shot start -> voice start
AFTER = 0.30      # voice end -> shot end (the 0.7 s flood starts before the voice ends)
HOLD = 1.1        # last shot: hold after the final word
TR = 0.7

words = json.load(open(os.path.join(HERE, 'words.json')))

def silences(path):
    err = subprocess.run(['ffmpeg', '-hide_banner', '-i', path, '-af', 'silencedetect=n=-40dB:d=0.1', '-f', 'null', '-'],
                         capture_output=True, text=True).stderr
    dur = float(re.search(r'Duration: (\d+):(\d+):([\d.]+)', err).group(3)) + 60 * float(re.search(r'Duration: (\d+):(\d+)', err).group(2))
    st = [float(x) for x in re.findall(r'silence_start: ([\d.]+)', err)]
    en = [float(x) for x in re.findall(r'silence_end: ([\d.]+)', err)]
    if len(en) < len(st): en.append(dur)
    return list(zip(st, en)), dur

lines = []
for i in range(1, 9):
    src = os.path.join(RAW, f'raw{i}.mp3')
    sil, dur = silences(src)
    cuts = []   # (from, to) removed from the source
    for a, b in sil:
        if a <= 0.01: cuts.append((0, max(0, b - HEAD)))
        elif b >= dur - 0.01: cuts.append((a + TAIL, dur))
        elif b - a > GAP:
            keep_a = GAP * .6; cuts.append((a + keep_a, b - (GAP - keep_a)))
    keep, pos = [], 0.0
    for a, b in cuts:
        if a > pos: keep.append((pos, a))
        pos = max(pos, b)
    if pos < dur: keep.append((pos, dur))
    # audio: concat kept pieces with 6 ms fades at every join
    fl, labels = [], []
    for k, (a, b) in enumerate(keep):
        fl.append(f'[0:a]atrim={a:.4f}:{b:.4f},asetpts=PTS-STARTPTS,afade=t=in:d=0.006,afade=t=out:st={max(0,b-a-0.006):.4f}:d=0.006[p{k}]')
        labels.append(f'[p{k}]')
    fl.append(''.join(labels) + f'concat=n={len(keep)}:v=0:a=1[o]')
    out = os.path.join(OUT, f'vo{i}.wav')
    subprocess.run(['ffmpeg', '-hide_banner', '-loglevel', 'error', '-y', '-i', src, '-filter_complex', ';'.join(fl),
                    '-map', '[o]', '-ar', '44100', out], check=True)
    newdur = sum(b - a for a, b in keep)
    def remap(t):
        removed = 0.0
        for a, b in cuts:
            if t >= b: removed += b - a
            elif t > a: return a - removed
        return t - removed
    ws = [[w, round(remap(s), 3), round(remap(e), 3)] for w, s, e in words[str(i)]]
    lines.append({'dur': round(newdur, 3), 'raw': round(dur, 3), 'words': ws, 'cut': round(dur - newdur, 3)})

# ---- shots
t, shots = 0.0, []
for i, L in enumerate(lines):
    v = t + LEAD[i]
    end = v + L['dur'] + (HOLD if i == 7 else AFTER)
    shots.append({'t0': round(t, 3), 't1': round(end, 3), 'vo': round(v, 3)})
    t = end
TOTAL = round(t, 3)

# ---- captions: one short sentence per chunk, longer ones split into 2-3 word pieces
SOFT = {'the', 'a', 'an', 'is', 'are', 'your', 'for', 'would', 'of', 'to', 'and', 'with', 'from', 'it'}
def chunks(sent):
    if len(sent) <= 3 or len(' '.join(w[0] for w in sent)) <= 18: return [sent]
    n = -(-len(sent) // 3); sizes = [len(sent) // n + (1 if k < len(sent) % n else 0) for k in range(n)]
    out, p = [], 0
    for z in sizes: out.append(sent[p:p + z]); p += z
    for k in range(len(out) - 1):   # never end a piece on a little word: push it to the next piece
        while len(out[k]) > 2 and out[k][-1][0].lower().strip('.,') in SOFT: out[k + 1].insert(0, out[k].pop())
    return out
caps = []
for i, L in enumerate(lines):
    v = shots[i]['vo']; sent = []
    for w in L['words']:
        sent.append(w)
        if w[0][-1] in '.?!,':
            for c in chunks(sent): caps.append({'shot': i, 'w': [[x, round(v + s, 3), round(v + e, 3)] for x, s, e in c]})
            sent = []
    if sent:
        for c in chunks(sent): caps.append({'shot': i, 'w': [[x, round(v + s, 3), round(v + e, 3)] for x, s, e in c]})
for k, c in enumerate(caps):   # each chunk stays up until the next one starts (or a beat after its line ends)
    nxt = caps[k + 1]['w'][0][1] if k + 1 < len(caps) else TOTAL
    c['t0'] = round(c['w'][0][1] - 0.04, 3)
    c['t1'] = round(min(nxt - 0.02, c['w'][-1][2] + 0.45), 3)

# ---- sonar clicks in the whale shot: one burst at the start, one on "clicks", one on "sound"
w7 = {w.strip('.,').lower(): s for w, s, e in lines[6]['words']}
rel = lambda s: shots[6]['vo'] - shots[6]['t0'] + s
bursts = [0.05, rel(w7['clicks']) + 0.05, rel(w7['sound']) + 0.1]
clicks = [round(b + k * 0.22, 3) for b in bursts for k in range(3)]

tl = {'total': TOTAL, 'tr': TR, 'shots': shots, 'caps': caps, 'clicks': clicks}
open(os.path.join(HERE, 'timeline.js'), 'w').write('// generated by build_timeline.py, do not edit\nwindow.TL = ' + json.dumps(tl) + ';\n')
env = [f'TOTAL={TOTAL}', 'S=(' + ' '.join(str(s['vo']) for s in shots) + ')',
       'CLICKS=(' + ' '.join(str(round(shots[6]['t0'] + c, 3)) for c in clicks) + ')', f'HIT={shots[7]["t0"]}']
open(os.path.join(HERE, 'timeline.env'), 'w').write('# generated by build_timeline.py\n' + '\n'.join(env) + '\n')
for i, L in enumerate(lines):
    print(f'line {i+1}: raw {L["raw"]:.2f}s -> {L["dur"]:.2f}s (cut {L["cut"]:.2f}s)  shot {shots[i]["t0"]:.2f}-{shots[i]["t1"]:.2f}')
print('TOTAL', TOTAL, '| captions', len(caps))
