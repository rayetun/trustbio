// Minimal Chrome DevTools Protocol driver. Node 22+ (global WebSocket). No npm.
const fs = require('fs');
const { spawn } = require('child_process');
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const sleep = ms => new Promise(r => setTimeout(r, ms));

async function launch(port, profile, headless = true) {
  const args = [`--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, '--no-first-run',
    '--no-default-browser-check', '--disable-extensions', '--hide-scrollbars', '--window-size=1600,1000',
    '--force-color-profile=srgb', 'about:blank'];
  if (headless) args.unshift('--headless=new');
  const proc = spawn(CHROME, args, { stdio: 'ignore', detached: false });
  for (let i = 0; i < 150; i++) {
    try { const r = await fetch(`http://127.0.0.1:${port}/json/version`); if (r.ok) return { proc, info: await r.json() }; } catch (e) {}
    await sleep(200);
  }
  throw new Error('chrome did not start');
}

class Browser {
  constructor(wsUrl) { this.ws = new WebSocket(wsUrl); this.id = 0; this.pending = new Map(); this.events = []; this.listeners = []; }
  open() { return new Promise((res, rej) => { this.ws.onopen = res; this.ws.onerror = rej;
    this.ws.onmessage = m => { const d = JSON.parse(m.data);
      if (d.id && this.pending.has(d.id)) { const p = this.pending.get(d.id); this.pending.delete(d.id); d.error ? p.rej(new Error(JSON.stringify(d.error))) : p.res(d.result); }
      else this.listeners.forEach(l => l(d)); }; }); }
  send(method, params = {}, sessionId) { const id = ++this.id; const msg = { id, method, params }; if (sessionId) msg.sessionId = sessionId;
    return new Promise((res, rej) => { this.pending.set(id, { res, rej }); this.ws.send(JSON.stringify(msg)); }); }
  async page(url = 'about:blank') {
    const { targetId } = await this.send('Target.createTarget', { url: 'about:blank' });
    const { sessionId } = await this.send('Target.attachToTarget', { targetId, flatten: true });
    const p = new Page(this, sessionId, targetId); await p.init(); if (url !== 'about:blank') await p.goto(url); return p;
  }
}

class Page {
  constructor(b, s, t) { this.b = b; this.s = s; this.t = t; }
  send(m, p) { return this.b.send(m, p, this.s); }
  async init() { await this.send('Page.enable'); await this.send('Runtime.enable');
    await this.send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }, { name: 'prefers-color-scheme', value: 'light' }] }); }
  async viewport(w, h, scale = 1) { await this.send('Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: scale, mobile: false }); }
  async goto(url, settle = 1500, timeout = 60000) {
    const loaded = new Promise(res => { const l = d => { if (d.sessionId === this.s && d.method === 'Page.loadEventFired') { this.b.listeners = this.b.listeners.filter(x => x !== l); res(); } }; this.b.listeners.push(l); });
    await this.send('Page.navigate', { url });
    await Promise.race([loaded, sleep(timeout)]); await sleep(settle);
  }
  async eval(expr) { const r = await this.send('Runtime.evaluate', { expression: expr, awaitPromise: true, returnByValue: true });
    if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception ? r.exceptionDetails.exception.description : r.exceptionDetails.text); return r.result.value; }
  async waitFor(expr, timeout = 120000, every = 1000) { const t0 = Date.now(); while (Date.now() - t0 < timeout) { try { const v = await this.eval(expr); if (v) return v; } catch (e) {} await sleep(every); } return null; }
  async shot(file, clip, full = false) {
    const params = { format: 'png', captureBeyondViewport: !!full || !!clip };
    if (clip) params.clip = Object.assign({ scale: 1 }, clip);
    const r = await this.send('Page.captureScreenshot', params); fs.writeFileSync(file, Buffer.from(r.data, 'base64')); return file;
  }
  async close() { await this.b.send('Target.closeTarget', { targetId: this.t }); }
}

async function connect(port) { const info = await (await fetch(`http://127.0.0.1:${port}/json/version`)).json(); const b = new Browser(info.webSocketDebuggerUrl); await b.open(); return b; }

// Boot Playground through the redirector; return the sandbox root URL
// (https://wpsandbox.wordpress.net/scope:xxxx/). The sandbox is cross-origin,
// so it is found in the frame tree rather than through contentDocument.
async function bootPlayground(b, redirector, timeout = 240000) {
  const pg = await b.page(); await pg.viewport(1440, 900);
  await pg.goto(redirector, 3000);
  const t0 = Date.now(); let scope = null, seen = 0;
  while (Date.now() - t0 < timeout) {
    await sleep(3000);
    const ft = await pg.send('Page.getFrameTree');
    const urls = []; const walk = n => { urls.push(n.frame.url); (n.childFrames || []).forEach(walk); }; walk(ft.frameTree);
    const s = urls.find(u => /wpsandbox\.wordpress\.net\/scope:/.test(u));
    if (s) { scope = s.replace(/(scope:[^/]+\/).*/, '$1'); if (++seen >= 4) break; }
  }
  return { pg, scope };
}

module.exports = { launch, connect, bootPlayground, sleep };
