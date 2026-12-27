const http = require('http'), fs = require('fs');
// Hands the local blueprint to Playground: http://127.0.0.1:8767/go
// (a same-origin fetch, then a top-level navigation, so no mixed-content block).
const path = require('path');
const F = path.join(__dirname, '..', '..', '.wordpress-org', 'blueprints', 'blueprint.json');
http.createServer((req, res) => {
  res.setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
  if (req.url.startsWith('/blueprint.json')) {
    const bp = JSON.parse(fs.readFileSync(F, 'utf8'));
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
