const http = require('http');
const fs = require('fs');
const { spawn } = require('child_process');

async function testLiveViewport(width, height, filename) {
  const chrome = spawn('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe', [
    '--headless=new',
    '--remote-debugging-port=9222',
    '--disable-gpu',
    'https://skinrosy.shohojkena.com/'
  ]);

  await new Promise(r => setTimeout(r, 2000));

  const list = await new Promise((resolve, reject) => {
    http.get('http://127.0.0.1:9222/json', res => {
      let d = '';
      res.on('data', c => d += c);
      res.on('end', () => resolve(JSON.parse(d)));
    }).on('error', reject);
  });

  const page = list.find(t => t.url && t.url.includes('skinrosy'));
  if (!page) {
    console.error('No live page found');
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
        console.log(`Live width ${width} check:`, res.result.result.value);
      }
      if (res.result && res.result.data) {
        fs.writeFileSync(filename, Buffer.from(res.result.data, 'base64'));
        console.log('Saved live screenshot:', filename);
        ws.close();
        chrome.kill();
        resolve();
      }
    };

    ws.onopen = () => {
      send('Emulation.setDeviceMetricsOverride', {
        width: width,
        height: height,
        deviceScaleFactor: 2,
        mobile: true
      });

      setTimeout(() => {
        send('Runtime.evaluate', {
          expression: `JSON.stringify({
            winW: window.innerWidth,
            scrollW: document.documentElement.scrollWidth,
            bodyScrollW: document.body.scrollWidth,
            hasHorizontalScroll: document.documentElement.scrollWidth > window.innerWidth
          })`,
          returnByValue: true
        });

        send('Page.captureScreenshot', {
          format: 'png',
          clip: { x: 0, y: 0, width: width, height: height, scale: 1 }
        });
      }, 1000);
    };
  });
}

(async () => {
  await testLiveViewport(375, 812, 'scratch/live_screen_375.png');
  await testLiveViewport(320, 650, 'scratch/live_screen_320.png');
  console.log('Live tests completed!');
})();
