const http = require('http');
const fs = require('fs');
const { spawn } = require('child_process');

async function captureFullPage(width, filename) {
  const chrome = spawn('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe', [
    '--headless=new',
    '--remote-debugging-port=9222',
    '--disable-gpu',
    'http://localhost:8180/'
  ]);

  await new Promise(r => setTimeout(r, 1500));

  const list = await new Promise((resolve, reject) => {
    http.get('http://127.0.0.1:9222/json', res => {
      let d = '';
      res.on('data', c => d += c);
      res.on('end', () => resolve(JSON.parse(d)));
    }).on('error', reject);
  });

  const page = list.find(t => t.url && t.url.includes('8180'));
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
        fs.writeFileSync(filename, Buffer.from(res.result.data, 'base64'));
        console.log('Saved full page:', filename);
        ws.close();
        chrome.kill();
        resolve();
      }
    };

    ws.onopen = async () => {
      send('Emulation.setDeviceMetricsOverride', {
        width: width,
        height: 800,
        deviceScaleFactor: 2,
        mobile: true
      });

      setTimeout(() => {
        send('Page.captureScreenshot', {
          format: 'png',
          captureBeyondViewport: true
        });
      }, 1000);
    };
  });
}

(async () => {
  await captureFullPage(375, 'scratch/full_375.png');
  console.log('Full page captured!');
})();
