// node montaje.cjs <salida.jpg> <columnas> <ancho de cada una> imagen…   una hoja con varias imágenes y su nombre
const path = require('path'), fs = require('fs'); const { chromium } = require(path.resolve(__dirname, '../../tests/e2e-stagehand/node_modules/playwright-core'));
(async () => {
    const [out, col, w, ...im] = process.argv.slice(2); const b = await chromium.launch({ executablePath: process.env.HOME + '/.cache/ms-playwright/chromium-1228/chrome-linux64/chrome', args: ['--no-sandbox', '--allow-file-access-from-files'] });
    const p = await b.newPage({ viewport: { width: col * (+w + 8) + 8, height: 400 } }); const f = path.join(path.dirname(path.resolve(out)), `.montaje-${process.pid}.html`);
    fs.writeFileSync(f, `<body style="margin:0;background:#333;font:13px sans-serif;color:#fff"><div style="display:grid;grid-template-columns:repeat(${col},${w}px);gap:8px;padding:8px;align-items:start">` + im.map((x) => `<div>${path.basename(x).replace(/\.\w+$/, '')}<img src="file://${path.resolve(x)}" style="width:${w}px;display:block"></div>`).join('') + '</div>');
    await p.goto('file://' + f, { waitUntil: 'load' }); await p.screenshot({ path: out, type: 'jpeg', quality: 82, fullPage: true }); fs.unlinkSync(f); await b.close();
})();
