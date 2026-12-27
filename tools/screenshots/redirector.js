const http = require('http'), fs = require('fs');
// Hands the local blueprint to Playground: http://127.0.0.1:8767/go
// (a same-origin fetch, then a top-level navigation, so no mixed-content block).
//
//   node tools/screenshots/redirector.js            the blueprint as published
//   node tools/screenshots/redirector.js --local    the same, but with this
//     checkout's plugin code: every plugin file changed since the release on
//     WordPress.org is written over it before activation, so an unreleased
//     version can be tried and photographed.
const path = require('path'), { execSync } = require('child_process');
const ROOT = path.join(__dirname, '..', '..');
const F = path.join(ROOT, '.wordpress-org', 'blueprints', 'blueprint.json');
const LOCAL = process.argv.includes('--local');

function overlay(bp) {
  const dist = fs.readFileSync(path.join(ROOT, '.distignore'), 'utf8').split(/\r?\n/).map(l => l.trim()).filter(l => l && !l.startsWith('#'));
  const shipped = f => /\.(php|css|js|json|txt)$/.test(f) && !dist.some(d => f === d || f.startsWith(d.replace(/^\//, '') + '/')) && !f.startsWith('.');
  // Changed against the last release tag, plus anything not committed yet.
  const tag = execSync('git describe --tags --abbrev=0', { cwd: ROOT }).toString().trim();
  const files = execSync(`git diff --name-only --diff-filter=AM ${tag}`, { cwd: ROOT }).toString().split('\n').filter(Boolean).filter(shipped);
  const steps = [];
  for (const s of bp.steps) {
    if (s.step === 'installPlugin' && s.pluginData && s.pluginData.slug === 'trustbio') {
      steps.push({ ...s, options: { activate: false } });
      for (const f of files) {
        steps.push({ step: 'writeFile', path: '/wordpress/wp-content/plugins/trustbio/' + f, data: fs.readFileSync(path.join(ROOT, f), 'utf8') });
      }
      steps.push({ step: 'activatePlugin', pluginPath: 'trustbio/trustbio.php' });
    } else steps.push(s);
  }
  console.log(`local: ${files.length} files over the release (${tag})`);
  return { ...bp, steps };
}

http.createServer((req, res) => {
  res.setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
  if (req.url.startsWith('/blueprint.json')) {
    let bp = JSON.parse(fs.readFileSync(F, 'utf8'));
    if (LOCAL) bp = overlay(bp);
    const u = new URL(req.url, 'http://x');
    if (u.searchParams.get('land')) bp.landingPage = u.searchParams.get('land');
    res.setHeader('Content-Type', 'application/json');
    return res.end(JSON.stringify(bp));
  }
  const q = req.url.includes('?') ? '&' + req.url.split('?')[1] : '';
  res.setHeader('Content-Type', 'text/html');
  res.end('<!doctype html><meta charset=utf-8><body>Redirecting...<script>'
    + 'fetch("/blueprint.json?cb="+Date.now()+"' + q + '",{cache:"no-store"}).then(r=>r.text()).then(t=>{'
    + 'location.replace("https://playground.wordpress.net/#"+encodeURIComponent(t));});'
    + '</script>');
}).listen(8767, '127.0.0.1', () => console.log('redirector on 8767'));
