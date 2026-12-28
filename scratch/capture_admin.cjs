const http = require('http');
const fs = require('fs');
const { spawn } = require('child_process');

async function captureAdminDashboard() {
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
      if (res.result && res.result.data) {
        fs.writeFileSync('scratch/admin_dash_before.png', Buffer.from(res.result.data, 'base64'));
        console.log('Saved admin dashboard screenshot');
        ws.close();
        chrome.kill();
        resolve();
      }
    };

    ws.onopen = () => {
      // Login to admin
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

      // Wait for dashboard redirect and capture screenshot
      setTimeout(() => {
        send('Page.navigate', { url: 'http://localhost:8180/admin' });
        setTimeout(() => {
          send('Page.captureScreenshot', { format: 'png' });
        }, 1200);
      }, 1500);
    };
  });
}

captureAdminDashboard();
