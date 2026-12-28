const http = require('http');
const { spawn } = require('child_process');

async function testBadge() {
  const chrome = spawn('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe', [
    '--headless=new',
    '--remote-debugging-port=9222',
    '--window-size=1440,900',
    '--disable-gpu',
    'http://localhost:8180/admin/login'
  ]);

  await new Promise(r => setTimeout(r, 2000));

  const list = await new Promise((resolve, reject) => {
    http.get('http://127.0.0.1:9222/json', res => {
      let d = '';
      res.on('data', c => d += c);
      res.on('end', () => resolve(JSON.parse(d)));
    }).on('error', reject);
  });

  const page = list.find(t => t.url && t.url.includes('admin'));
  const ws = new WebSocket(page.webSocketDebuggerUrl);

  return new Promise(resolve => {
    let id = 1;
    const callbacks = {};
    const send = (method, params = {}) => {
      const msgId = id++;
      return new Promise(res => {
        callbacks[msgId] = res;
        ws.send(JSON.stringify({ id: msgId, method, params }));
      });
    };

    ws.onmessage = msg => {
      const res = JSON.parse(msg.data);
      if (res.id && callbacks[res.id]) {
        callbacks[res.id](res);
        delete callbacks[res.id];
      }
    };

    ws.onopen = async () => {
      await send('Runtime.evaluate', {
        expression: `(() => {
          const email = document.querySelector('input[name="email"], input[type="email"]');
          const pass = document.querySelector('input[name="password"], input[type="password"]');
          const btn = document.querySelector('button[type="submit"]');
          if (email && pass) {
            email.value = 'superadmin@skinsosy.com';
            pass.value = '#Admin7890';
            btn.click();
            return 'logging in';
          }
          return 'no inputs';
        })()`,
        returnByValue: true
      });

      await new Promise(r => setTimeout(r, 1500));
      await send('Page.navigate', { url: 'http://localhost:8180/admin' });
      await new Promise(r => setTimeout(r, 1200));

      const evalRes = await send('Runtime.evaluate', {
        expression: `(() => {
          const badge = document.querySelector('.navbar-vertical .nav-link-title .badge, .navbar-vertical .nav-link .badge');
          if (!badge) return 'NO BADGE FOUND';
          const link = badge.closest('.nav-link');
          const cs = getComputedStyle(badge);
          const r = badge.getBoundingClientRect();
          const lr = link.getBoundingClientRect();
          return JSON.stringify({
            text: badge.textContent.trim(),
            badgeRect: { top: r.top, left: r.left, width: r.width, height: r.height },
            linkRect: { top: lr.top, left: lr.left, width: lr.width, height: lr.height },
            offsetFromLinkTop: r.top - lr.top,
            computed: {
              position: cs.position,
              top: cs.top,
              right: cs.right,
              transform: cs.transform
            }
          }, null, 2);
        })()`,
        returnByValue: true
      });

      console.log('RESULT:', evalRes.result.result.value);
      ws.close();
      chrome.kill();
      resolve();
    };
  });
}

testBadge();
