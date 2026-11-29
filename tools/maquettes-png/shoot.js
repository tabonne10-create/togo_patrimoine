const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const os = require('os');

const man = JSON.parse(fs.readFileSync(path.join(__dirname, 'html', 'manifest.json')));
const chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const outDir = path.resolve(__dirname, '../../docs/maquettes-figma/png');
fs.mkdirSync(outDir, { recursive: true });
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'chrome-prof-'));

for (const m of man) {
  const src = path.join(__dirname, 'html', m.f);
  const dst = path.join(outDir, m.out);
  if (fs.existsSync(dst) && fs.statSync(dst).size > 5000) { console.log(m.out, 'OK (existant)'); continue; }
  try {
    execFileSync(chrome, [
      '--headless=new', '--disable-gpu', '--hide-scrollbars',
      '--no-first-run', '--disable-extensions', '--disable-background-networking',
      '--force-device-scale-factor=2',
      '--virtual-time-budget=8000',
      '--user-data-dir=' + profile,
      '--window-size=' + m.w + ',' + m.h,
      '--screenshot=' + dst,
      'file:///' + src.replace(/\\/g, '/')
    ], { stdio: 'pipe', timeout: 60000 });
    console.log(m.out, fs.existsSync(dst) ? fs.statSync(dst).size + ' o' : 'FAIL');
  } catch (e) {
    console.log(m.out, 'ERREUR', String(e.message).slice(0, 100));
  }
}
