// usage:
//   node render.cjs stills outDir t1 t2 t3 ...      -> PNG per time
//   node render.cjs video out.mp4 [fps] [start] [end]  -> frame-by-frame render piped to ffmpeg
const { chromium } = require('playwright');
const { spawn } = require('child_process');
const fs = require('fs');
const path = require('path');

const [, , mode, out, ...rest] = process.argv;
const VERT = process.env.VERT === '1';
const page_url = 'file://' + path.join(__dirname, 'index.html') + '?render=1' + (VERT ? '&v=1' : '');

async function open() {
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: VERT ? { width: 1080, height: 1920 } : { width: 1920, height: 1080 } });
  page.on('pageerror', e => { console.error('PAGE ERROR', e.message); process.exitCode = 1; });
  page.on('console', m => { if (m.type() === 'error') console.error('console:', m.text()); });
  await page.goto(page_url);
  await page.evaluate(() => window.ready);
  return { browser, page };
}

(async () => {
  const { browser, page } = await open();
  if (mode === 'stills') {
    fs.mkdirSync(out, { recursive: true });
    for (const t of rest.map(Number)) {
      const url = await page.evaluate(t => { renderAt(t); return document.getElementById('c').toDataURL('image/png'); }, t);
      fs.writeFileSync(path.join(out, `t${String(t).padStart(5, '0')}.png`), Buffer.from(url.split(',')[1], 'base64'));
    }
  } else if (mode === 'video') {
    const fps = Number(rest[0] || 25);
    const total = await page.evaluate(() => window.TOTAL);
    const start = Number(rest[1] || 0), end = Number(rest[2] || total);
    const f0 = Math.round(start * fps), f1 = Math.round(end * fps);
    const ff = spawn('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'image2pipe', '-framerate', String(fps), '-i', '-',
      '-c:v', 'libx264', '-preset', 'slow', '-crf', process.env.CRF || '13', ...(process.env.CRF ? [] : ['-tune', 'grain']), '-pix_fmt', 'yuv420p', '-movflags', '+faststart', out],
      { stdio: ['pipe', 'inherit', 'inherit'] });
    const t0 = Date.now();
    for (let f = f0; f < f1; f++) {
      const url = await page.evaluate(t => { renderAt(t); return document.getElementById('c').toDataURL('image/png'); }, f / fps);
      const buf = Buffer.from(url.split(',')[1], 'base64');
      if (!ff.stdin.write(buf)) await new Promise(r => ff.stdin.once('drain', r));
      if (f % 50 === 0) console.log(`frame ${f - f0}/${f1 - f0}  ${((Date.now() - t0) / 1000).toFixed(0)}s`);
    }
    ff.stdin.end();
    await new Promise(r => ff.on('close', r));
    console.log('done', out);
  } else if (mode === 'events') {
    const ev = await page.evaluate(() => window.EVENTS);
    fs.writeFileSync(out, JSON.stringify(ev, null, 2));
  }
  await browser.close();
})();
