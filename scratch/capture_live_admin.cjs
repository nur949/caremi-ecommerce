const http = require('http');
const fs = require('fs');
const { spawn } = require('child_process');

async function captureLiveAdminDashboard() {
  const chrome = spawn('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe', [
    '--headless=new',
    '--remote-debugging-port=9222',
    '--window-size=1440,900',
    '--disable-gpu',
    'https://skinrosy.shohojkena.com/admin/login'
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
  if (!page) {
    console.error('No admin page found');
    chrome.kill();
    return;
  }
  const ws = new WebSocket(page.webSocketDebuggerUrl);

  return new Promise((resolve) => {
    let id = 1;
    const send = (method, params = {}) => {
      const msgId = id++;
      ws.send(JSON.stringify({ id: msgId, method, params }));
      return msgId;
    };

    ws.onmessage = (msg) => {
      const res = JSON.parse(msg.data);
      if (res.result && res.result.result) {
        console.log('Live font check:', res.result.result.value);
      }
      if (res.result && res.result.data) {
        fs.writeFileSync('scratch/live_admin_dash.png', Buffer.from(res.result.data, 'base64'));
        console.log('Saved live admin dashboard screenshot');
        ws.close();
        chrome.kill();
        resolve();
      }
    };

    ws.onopen = () => {
      // Login
      send('Runtime.evaluate', {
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

      setTimeout(() => {
        send('Page.navigate', { url: 'https://skinrosy.shohojkena.com/admin' });
        setTimeout(() => {
          send('Runtime.evaluate', {
            expression: `(() => {
              const dashTitle = document.querySelector('.dash-title');
              const kpiVal = document.querySelector('.kpi-value');
              return JSON.stringify({
                dashTitleFont: dashTitle ? getComputedStyle(dashTitle).fontFamily : null,
                dashTitleWeight: dashTitle ? getComputedStyle(dashTitle).fontWeight : null,
                kpiValFont: kpiVal ? getComputedStyle(kpiVal).fontFamily : null,
                kpiValWeight: kpiVal ? getComputedStyle(kpiVal).fontWeight : null
              });
            })()`,
            returnByValue: true
          });

          send('Page.captureScreenshot', { format: 'png' });
        }, 1500);
      }, 1500);
    };
  });
}

captureLiveAdminDashboard();
