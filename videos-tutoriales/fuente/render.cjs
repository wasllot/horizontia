// Empaqueta el motor y renderiza. Las capturas las sirve un servidor local dentro de este mismo proceso.
//   node render.cjs paquete                       (una vez, y cada vez que cambie motor/src)
//   node render.cjs hoja <id> [cada=1.5] [desde] [hasta]   hoja de contacto con un cuadro cada N segundos
//   node render.cjs cuadro <id> <segundos,…>      cuadros sueltos a tamaño completo
//   node render.cjs final <id> [id…]              el MP4
const fs = require('fs');
const http = require('http');
const path = require('path');
const AQUI = __dirname, MOTOR = path.join(AQUI, 'motor'), PAQUETE = path.join(AQUI, process.env.PAQUETE || 'paquete');
const dep = (n) => require(path.join(MOTOR, 'node_modules', n));
const { selectComposition, renderStill, renderMedia, openBrowser } = dep('@remotion/renderer');
// GL: 'nada' dibuja sin aceleración, que en este equipo (WSL, sin tarjeta gráfica) es unas 5 veces más rápido que 'swangle' y se ve igual.
const GL = process.env.GL || 'nada', HILOS = Number(process.env.HILOS || 2);

const servidor = () => new Promise((ok, no) => {
    const s = http.createServer((q, r) => {
        const f = path.join(AQUI, 'capturas', decodeURIComponent(q.url.split('?')[0]));
        fs.readFile(f, (e, b) => { if (e) { r.writeHead(404); r.end(); return; } r.writeHead(200, { 'Content-Type': f.endsWith('.png') ? 'image/png' : 'image/jpeg', 'Access-Control-Allow-Origin': '*', 'Cache-Control': 'max-age=3600' }); r.end(b); });
    });
    s.on('error', (e) => (e.code === 'EADDRINUSE' ? ok(null) : no(e)));   // otro render ya lo sirve
    s.listen(8137, '127.0.0.1', () => ok(s));
});
const guion = (id) => JSON.parse(fs.readFileSync(path.join(AQUI, 'tiempos', `${id}.json`), 'utf8'));
const op = { chromiumOptions: { gl: GL === 'nada' ? null : GL }, timeoutInMilliseconds: 120000, logLevel: 'error' };

async function cuadros(id, segundos, escala, carpeta) {
    const inputProps = guion(id);
    const comp = await selectComposition({ serveUrl: PAQUETE, id: 'Pantalla', inputProps, ...op });
    fs.mkdirSync(carpeta, { recursive: true });
    const nav = await openBrowser('chrome', { chromiumOptions: op.chromiumOptions, logLevel: 'error' });
    const cola = segundos.map((s) => Math.min(comp.durationInFrames - 1, Math.round(s * comp.fps))); const salidas = [];
    await Promise.all([0, 1].map(async () => {
        while (cola.length) {
            const f = cola.shift(); const output = path.join(carpeta, `${id}-${String(f).padStart(5, '0')}.jpeg`);
            await renderStill({ serveUrl: PAQUETE, composition: comp, inputProps, frame: f, output, imageFormat: 'jpeg', jpegQuality: escala === 1 ? 97 : 86, scale: escala, puppeteerInstance: nav, ...op });
            salidas.push({ f, output });
        }
    }));
    await nav.close({ silent: true }).catch(() => {});
    return salidas.sort((a, b) => a.f - b.f);
}

(async () => {
    const [modo, ...a] = process.argv.slice(2);
    if (modo === 'paquete') {
        const { bundle } = dep('@remotion/bundler');
        fs.rmSync(PAQUETE, { recursive: true, force: true });
        await bundle({ entryPoint: path.join(MOTOR, 'src', 'index.tsx'), outDir: PAQUETE, publicDir: path.join(MOTOR, 'public'), rootDir: MOTOR });
        console.log('paquete listo'); return;
    }
    const s = await servidor();
    if (modo === 'hoja') {
        const id = a[0], cada = Number(a[1] || 1.5), g = guion(id), desde = Number(a[2] || 0), hasta = Math.min(Number(a[3] || 1e9), g.frames / g.fps);
        const seg = []; for (let x = desde; x < hasta; x += cada) seg.push(x);
        const carpeta = path.join(AQUI, 'hojas', id); fs.rmSync(carpeta, { recursive: true, force: true });
        const t0 = Date.now(); const r = await cuadros(id, seg, 0.28, carpeta);
        fs.writeFileSync(path.join(carpeta, 'lista.json'), JSON.stringify(r.map((x) => ({ s: x.f / g.fps, archivo: x.output }))));
        console.log(`${r.length} cuadros en ${((Date.now() - t0) / 1000).toFixed(0)} s`);
    } else if (modo === 'cuadro') {
        const r = await cuadros(a[0], a[1].split(',').map(Number), 1, path.join(AQUI, 'cuadros')); r.forEach((x) => console.log(x.output));
    } else if (modo === 'final') {
        fs.mkdirSync(path.join(AQUI, 'salida'), { recursive: true });
        for (const id of a) {
            const inputProps = guion(id); const comp = await selectComposition({ serveUrl: PAQUETE, id: 'Pantalla', inputProps, ...op });
            const t0 = Date.now(); let ultimo = -1; const outputLocation = path.join(AQUI, 'salida', `${id}${process.env.PARTE ? '-' + process.env.PARTE : ''}.mp4`);
            await renderMedia({ serveUrl: PAQUETE, composition: comp, inputProps, codec: 'h264', crf: 17, x264Preset: 'medium', pixelFormat: 'yuv420p', colorSpace: 'bt709', imageFormat: 'jpeg', jpegQuality: 94, muted: true, concurrency: HILOS, outputLocation, ...(process.env.RANGO ? { frameRange: process.env.RANGO.split('-').map(Number) } : {}), ...op, offthreadVideoCacheSizeInBytes: null,
                onProgress: ({ progress }) => { const p = Math.floor(progress * 10); if (p !== ultimo) { ultimo = p; console.log(`${id}: ${p * 10}% (${((Date.now() - t0) / 1000).toFixed(0)} s)`); } } });
            console.log(`${id}: listo en ${((Date.now() - t0) / 1000).toFixed(0)} s → ${outputLocation} (${(fs.statSync(outputLocation).size / 1e6).toFixed(1)} MB)`);
        }
    }
    if (modo === 'copia') {   // copia pequeña: poca memoria, sirve de referencia para compara.py
        for (const id of a) {
            const inputProps = guion(id); const comp = await selectComposition({ serveUrl: PAQUETE, id: 'Pantalla', inputProps, ...op }); const t0 = Date.now();
            await renderMedia({ serveUrl: PAQUETE, composition: comp, inputProps, codec: 'h264', crf: 18, x264Preset: 'veryfast', pixelFormat: 'yuv420p', colorSpace: 'bt709', imageFormat: 'jpeg', jpegQuality: 90, muted: true, scale: 0.2, concurrency: HILOS, outputLocation: path.join(AQUI, 'ensayo', `copia-${id}.mp4`), ...op, offthreadVideoCacheSizeInBytes: null });
            console.log(`${id}: copia en ${((Date.now() - t0) / 1000).toFixed(0)} s`);
        }
    }
    s?.close(); process.exit(0);
})().catch((e) => { console.error('FALLO', e.message?.slice(0, 1500) || e); process.exit(1); });
