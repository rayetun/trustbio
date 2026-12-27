// Render design/screenshots.html#N to .wordpress-org/screenshot-N.png at 1600x1000.
//   node tools/screenshots/render.js [N,N...]      (default: every shot)
// Serves the repo over HTTP so the page can fetch its captures and JSON-LD.
const fs = require('fs'), path = require('path'), http = require('http'), os = require('os');
const { launch, connect, sleep } = require('./cdp.js');
const ROOT = path.join(__dirname, '..', '..');
const TYPES = { '.html': 'text/html', '.png': 'image/png', '.json': 'application/json', '.js': 'text/javascript' };

const server = http.createServer((req, res) => {
  const file = path.join(ROOT, decodeURIComponent(req.url.split('?')[0]));
  if (!file.startsWith(ROOT) || !fs.existsSync(file) || fs.statSync(file).isDirectory()) { res.statusCode = 404; return res.end(); }
  res.setHeader('Content-Type', TYPES[path.extname(file)] || 'application/octet-stream');
  res.setHeader('Cache-Control', 'no-store');
  fs.createReadStream(file).pipe(res);
});

(async () => {
  await new Promise(r => server.listen(8768, '127.0.0.1', r));
  const html = fs.readFileSync(path.join(ROOT, 'design', 'screenshots.html'), 'utf8');
  const count = (html.match(/\{ layout: '/g) || []).length;
  const want = process.argv[2] ? process.argv[2].split(',').map(Number) : [...Array(count).keys()].map(i => i + 1);
  const { proc } = await launch(9341, fs.mkdtempSync(path.join(os.tmpdir(), 'trustbio-render-')));
  const b = await connect(9341);
  const p = await b.page();
  await p.viewport(1600, 1000, 1);
  for (const n of want) {
    await p.goto('about:blank', 100);
    await p.goto(`http://127.0.0.1:8768/design/screenshots.html?cb=${Date.now()}#${n}`, 300);
    const ok = await p.waitFor('window.__ready === true', 20000, 200);
    await sleep(300);
    const out = path.join(ROOT, '.wordpress-org', `screenshot-${n}.png`);
    await p.shot(out, { x: 0, y: 0, width: 1600, height: 1000 });
    console.log(`#${n}`, ok ? 'ok' : 'NOT READY', out);
  }
  proc.kill(); server.close();
})().catch(e => { console.error(e); process.exit(1); });
