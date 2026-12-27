// Boot the TrustBio blueprint once in Playground, then shoot each screen at 2x.
//   node tools/screenshots/redirector.js   (leave running)
//   node tools/screenshots/capture.js [outDir] [job,job]
// Uses the Chrome already installed, over the DevTools protocol. No npm.
const fs = require('fs');
const { launch, connect, bootPlayground, sleep } = require('./cdp.js');
const path = require('path'), os = require('os');
// Start redirector.js first. Raw captures go to screenshots/listing/ (gitignored).
const OUT = process.argv[2] || path.join(__dirname, '..', '..', 'screenshots', 'listing');
const ONLY = process.argv[3] || '';
const SCALE = 2;

// Front end: no toolbar, no Ipsum floating search button.
const FRONT_CSS = `#wpadminbar{display:none!important} html{margin-top:0!important}
  .wp-block-search, [class*="search"][class*="floating"], button[aria-label*="Search"]{display:none!important}`;
// Admin: no WordPress menu or toolbar, so TrustBio's own screen fills the frame.
const ADMIN_CSS = `#wpadminbar,#adminmenumain,#adminmenuback,#adminmenuwrap,#wpfooter,.notice,.update-nag,#screen-meta-links{display:none!important}
  html.wp-toolbar{padding-top:0!important} #wpcontent,#wpfooter{margin-left:0!important} #wpbody-content{padding-bottom:0!important}
  a[href*="trustbio-upgrade"]{display:none!important}`;

// clip: selector -> its box (+pad); or {x,y,w,h}; or 'page' for the whole page.
const JOBS = [
  { name: 'post-top', path: 'how-to-read-your-blood-pressure-numbers/', w: 1280, h: 900, css: FRONT_CSS,
    clip: { sel: 'main, .wp-site-blocks', from: 'header', h: 1040 } },
  { name: 'post-boxes', path: 'how-to-read-your-blood-pressure-numbers/', w: 1280, h: 900, css: FRONT_CSS,
    clip: { sel: '.trustbio-author-section', pad: 40 } },
  { name: 'author-page', path: 'authors/maya-chen/', w: 1440, h: 900, css: FRONT_CSS, clip: 'page' },
  { name: 'layouts', path: 'author-box-layouts/', w: 1280, h: 900, css: FRONT_CSS, clip: 'page' },
  { name: 'credentials', path: 'wp-admin/admin.php?page=trustbio-credentials&author_id=1', w: 1600, h: 900, css: ADMIN_CSS, admin: true, clip: 'page', settle: 3000 },
  { name: 'box-builder', path: 'wp-admin/admin.php?page=trustbio-boxes&action=edit&id=1', w: 1440, h: 900, css: ADMIN_CSS, admin: true, clip: 'page', settle: 4000 },
  { name: 'authors', path: 'wp-admin/admin.php?page=trustbio-authors', w: 1600, h: 900, css: ADMIN_CSS, admin: true, clip: 'page', settle: 3000 },
  { name: 'dashboard', path: 'wp-admin/admin.php?page=trustbio', w: 1440, h: 900, css: ADMIN_CSS, admin: true, clip: 'page', settle: 3000 },
  { name: 'categories', path: 'wp-admin/admin.php?page=trustbio-categories', w: 1440, h: 900, css: ADMIN_CSS, admin: true, clip: 'page', settle: 3000 },
  { name: 'review-bars', path: 'wp-admin/admin.php?page=trustbio-review-bars&action=edit&id=1', w: 1440, h: 900, css: ADMIN_CSS, admin: true, clip: 'page', settle: 3500 },
  { name: 'editor', path: 'wp-admin/post.php?post=EDITPOST&action=edit', w: 1440, h: 900, css: '#wpadminbar{display:none!important}', admin: true, clip: 'viewport', settle: 9000, editor: true },
];

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const { proc } = await launch(9340, fs.mkdtempSync(path.join(os.tmpdir(), 'trustbio-cap-')));
  const b = await connect(9340);
  const t0 = Date.now();
  const { scope } = await bootPlayground(b, 'http://127.0.0.1:8767/go');
  console.log('boot', ((Date.now() - t0) / 1000).toFixed(0) + 's', scope);
  if (!scope) { proc.kill(); process.exit(1); }
  const p = await b.page();

  // The id of the blood-pressure article, for the editor job.
  await p.viewport(1280, 900, 1);
  await p.goto(scope + 'how-to-read-your-blood-pressure-numbers/', 2000);
  const postId = await p.eval(`(document.body.className.match(/postid-(\\d+)/) || [])[1] || ''`);
  console.log('post id', postId);

  const meta = {};
  for (const j of JOBS) {
    if (ONLY && !ONLY.split(',').includes(j.name)) continue;
    await p.viewport(j.w, j.h, SCALE);
    await p.goto(scope + j.path.replace('EDITPOST', postId), j.settle || 2500);
    if (j.css) await p.eval(`(() => { const s = document.createElement('style'); s.textContent = ${JSON.stringify(j.css)}; document.head.appendChild(s); })()`);
    // Lazy images never load in a clipped full-page shot.
    await p.eval(`(async () => { document.querySelectorAll('img[loading=lazy]').forEach(i => i.loading = 'eager'); await Promise.all([...document.images].map(i => i.decode().catch(() => {}))); })()`);
    if (j.editor) {
      // Close the welcome guide if it still shows, then open TrustBio's sidebar.
      await p.eval(`document.querySelectorAll('.components-modal__screen-overlay button[aria-label=Close]').forEach(b => b.click())`);
      await sleep(800);
      const opened = await p.eval(`(() => { const b = [...document.querySelectorAll('button')].find(b => /TrustBio/i.test(b.getAttribute('aria-label') || '')); if (b) { if (b.getAttribute('aria-pressed') !== 'true' && b.getAttribute('aria-expanded') !== 'true') b.click(); return b.getAttribute('aria-label'); } return null; })()`);
      console.log('  editor sidebar button:', opened);
      await sleep(2500);
    }
    await sleep(600);
    const errs = await p.eval(`(document.body.innerText.match(/(Fatal error|Warning:|Notice:|Deprecated:)[^\\n]{0,160}/g) || []).filter(s => !/direct access/.test(s)).slice(0,3)`);
    let clip = null;
    if (j.clip === 'page') {
      const dims = await p.eval(`({ w: document.documentElement.scrollWidth, h: Math.min(document.documentElement.scrollHeight, 4000) })`);
      clip = { x: 0, y: 0, width: dims.w, height: dims.h };
    } else if (j.clip === 'viewport') {
      clip = { x: 0, y: 0, width: j.w, height: j.h };
    } else if (j.clip.sel) {
      const r = await p.eval(`(() => { const e = document.querySelector(${JSON.stringify(j.clip.sel)}); if (!e) return null; const r = e.getBoundingClientRect(); return { x: r.left + scrollX, y: r.top + scrollY, w: r.width, h: r.height }; })()`);
      if (!r) { console.log(j.name, 'SELECTOR NOT FOUND', j.clip.sel); continue; }
      const pad = j.clip.pad || 0;
      clip = j.clip.from === 'header'
        ? { x: 0, y: 0, width: j.w, height: j.clip.h }
        : { x: Math.max(0, r.x - pad), y: Math.max(0, r.y - pad), width: Math.min(j.w, r.w + pad * 2), height: r.h + pad * 2 };
    }
    await p.shot(`${OUT}/${j.name}.png`, clip);
    meta[j.name] = clip;
    console.log(j.name, JSON.stringify(clip), errs.length ? 'ERRORS: ' + errs.join(' | ') : '');
  }

  // The structured data of the article, for the schema shot.
  await p.viewport(1280, 900, 1);
  await p.goto(scope + 'how-to-read-your-blood-pressure-numbers/', 2000);
  const ld = await p.eval(`[...document.querySelectorAll('script[type="application/ld+json"]')].map(s => s.textContent)`);
  fs.writeFileSync(`${OUT}/jsonld.json`, JSON.stringify(ld, null, 1));
  fs.writeFileSync(`${OUT}/clips.json`, JSON.stringify(meta, null, 1));
  console.log('json-ld blocks:', ld.length);
  proc.kill();
})().catch(e => { console.error(e); process.exit(1); });
