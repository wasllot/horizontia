// Prepara el material de ejemplo: la portada del curso y los paquetes .zip (uno correcto y los que provocan cada error).
import { createRequire } from 'node:module'; import { execFileSync } from 'node:child_process'; import fs from 'node:fs'; import path from 'node:path';
const A = path.dirname(new URL(import.meta.url).pathname), R = path.resolve(A, '../..');
const { chromium } = createRequire(import.meta.url)(R + '/tests/e2e-stagehand/node_modules/playwright-core');
const b = await chromium.launch({ executablePath: process.env.HOME + '/.cache/ms-playwright/chromium-1228/chrome-linux64/chrome', args: ['--no-sandbox', '--allow-file-access-from-files'] });
const p = await b.newPage({ viewport: { width: 1600, height: 900 } }); await p.goto('file://' + A + '/portada/portada.html'); await p.screenshot({ path: A + '/portada-astronomia.jpg', type: 'jpeg', quality: 90 });
await p.setViewportSize({ width: 1000, height: 640 }); await p.goto('file://' + A + '/sistema-solar/index.html'); await p.waitForTimeout(400); await p.screenshot({ path: '/tmp/s0.png' }); await p.click('#ir'); await p.click('#fila button:nth-child(5)'); await p.screenshot({ path: '/tmp/s1.png' }); await p.click('#aq'); await p.screenshot({ path: '/tmp/s2.png' });
await b.close();
execFileSync('python3', ['-I', '-c', `
import zipfile,os,sys
a=sys.argv[1]; f=[('imsmanifest.xml',open(a+'/sistema-solar/imsmanifest.xml').read()),('index.html',open(a+'/sistema-solar/index.html').read())]; w=open(a+'/sistema-solar/roboto.woff2','rb').read()
def z(n,pre='',cambia=lambda s:s):
    with zipfile.ZipFile(a+'/'+n,'w',zipfile.ZIP_DEFLATED) as q:
        for k,v in f: q.writestr(pre+k,cambia(v) if k.endswith('xml') else v)
        q.writestr(pre+'roboto.woff2',w)
z('sistema-solar-scorm.zip'); z('sistema-solar-en-carpeta.zip','sistema-solar/'); d=open(a+'/sistema-solar-scorm.zip','rb').read(); open(a+'/sistema-solar-incompleto.zip','wb').write(d[:len(d)//2])
`, A]);
console.log(fs.readdirSync(A));
