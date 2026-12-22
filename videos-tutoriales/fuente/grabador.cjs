// Grabador de pantallas: abre la web local y guarda «estados» (la página entera, con la posición de las piezas que se nombren) y «tecleos»
// (un recorte por letra escrita). El director los anima después. Uso: ver grabaciones/*.cjs
const fs = require('fs');
const path = require('path');
const { abrir, BASE } = require('./comun.cjs');
const AQUI = __dirname;

async function grabar({ id, quien = 'tutor', ancho = 1440, alto = 810, dpr = 2 }) {
    const { browser, ctx, page, errores, entrar } = await abrir({ quien, width: ancho, height: alto, dpr });
    let salida, datos, alturaActual = alto, vivos = 0, ultimo = Date.now();
    const mia = (r) => /\/livewire\/|\/upload/.test(r.url());
    page.on('request', (r) => { if (mia(r)) { vivos++; ultimo = Date.now(); } });
    const fuera = (r) => { if (mia(r)) { vivos = Math.max(0, vivos - 1); ultimo = Date.now(); } };
    page.on('requestfinished', fuera); page.on('requestfailed', fuera);
    page.on('dialog', (d) => d.accept().catch(() => {}));

    const g = {
        page, ctx, BASE,
        empezar(otro, conserva) { id = otro; salida = path.join(AQUI, 'capturas', id); if (!conserva) fs.rmSync(salida, { recursive: true, force: true }); fs.mkdirSync(salida, { recursive: true }); datos = { id, ancho, dpr, estados: {}, tecleos: {} }; },
        /** Espera a que Livewire termine y la página se quede quieta. */
        async quieta(ms = 450, tope = 45000) {
            const t0 = Date.now(); ultimo = Math.max(ultimo, t0); await page.waitForTimeout(120);
            while (Date.now() - t0 < tope && (vivos > 0 || Date.now() - ultimo < ms)) await page.waitForTimeout(60);
            await page.waitForTimeout(250);
        },
        /** Quita lo que tapa y no es de la pantalla: avisos flotantes, barra de cookies, cursor de texto y barras de desplazamiento. */
        limpiar: () => page.evaluate(() => {
            if (document.getElementById('grabador-css')) return;
            const st = document.createElement('style'); st.id = 'grabador-css';
            st.textContent = `*{caret-color:transparent!important;scroll-behavior:auto!important} ::-webkit-scrollbar{display:none!important} #toast-container,.toast,.phpdebugbar,.cookie-consent,.js-cookie-consent,[class*="cookie"],.am-chat-float,.tk-loader,.preloader-outer,[class*="ai-tutor"],.ht-tutor,.at-fab{display:none!important}`;
            st.textContent += `.note-toolbar{position:relative!important;top:auto!important;width:auto!important} .note-editing-area{margin-top:0!important}`;
            document.head.appendChild(st); document.documentElement.setAttribute('spellcheck', 'false'); document.body.setAttribute('spellcheck', 'false');
            for (const e of document.querySelectorAll('.note-editable, textarea, input')) e.setAttribute('spellcheck', 'false');
        }),
        async ir(r, espera) {
            await page.goto(BASE + r, { waitUntil: 'load' });
            if (/\/login/.test(page.url())) { await entrar(); await page.goto(BASE + r, { waitUntil: 'load' }); }
            if (espera) await (typeof espera === 'string' ? page.locator(espera) : espera).first().waitFor();
            await g.quieta(700); await g.limpiar(); await page.evaluate(() => document.fonts.ready);
        },
        async caja(loc) {
            if (!loc) return null;
            if (typeof loc === 'string') loc = page.locator(loc);
            if (typeof loc === 'object' && 'x' in loc && 'w' in loc) return loc;
            const lista = Array.isArray(loc) ? loc : [loc]; let x0 = 1e9, y0 = 1e9, x1 = -1e9, y1 = -1e9;
            for (let l of lista) {
                if (typeof l === 'string') l = page.locator(l);
                if (!(await l.count().catch(() => 0))) continue;
                const b = await l.first().boundingBox({ timeout: 1500 }).catch(() => null); if (!b) continue;
                x0 = Math.min(x0, b.x); y0 = Math.min(y0, b.y); x1 = Math.max(x1, b.x + b.width); y1 = Math.max(y1, b.y + b.height);
            }
            if (x1 < x0) return null;
            const dy = await page.evaluate(() => scrollY);
            return { x: +x0.toFixed(1), y: +(y0 + dy).toFixed(1), w: +(x1 - x0).toFixed(1), h: +(y1 - y0).toFixed(1) };
        },
        /** La ventana tan alta como la página: nada se desplaza y todos los estados comparten coordenadas. */
        async ajustar(max = 2400, min = alto) {
            const h = await page.evaluate(() => { let m = 0; for (const e of document.querySelectorAll('main, .am-main, .am-dashboardwrapper, .cr-course-box, .cr-builder, body')) m = Math.max(m, e.getBoundingClientRect().bottom + scrollY); return Math.max(m, document.documentElement.scrollHeight); });
            const quiero = Math.min(max, Math.max(min, Math.ceil(h)));
            if (quiero > alturaActual) { alturaActual = quiero; await page.setViewportSize({ width: ancho, height: quiero }); await g.quieta(300); }
        },
        async alto(h) { alturaActual = h; await page.setViewportSize({ width: ancho, height: h }); await g.quieta(300); },
        async estado(nombre, piezas = {}, { max, raton = false } = {}) {
            await g.ajustar(max); await g.limpiar();
            if (!raton) await page.mouse.move(ancho - 3, 3);
            await page.waitForTimeout(220);
            const rects = {};
            for (const [k, loc] of Object.entries(piezas)) { rects[k] = await g.caja(loc); if (!rects[k]) console.log(`  · ${nombre}: sin caja para «${k}»`); }
            await page.screenshot({ path: path.join(salida, `${nombre}.png`) });
            datos.estados[nombre] = { src: `${id}/${nombre}.png`, w: ancho, h: alturaActual, rects };
            console.log('estado', nombre, `${ancho}×${alturaActual}`); return rects;
        },
        /** Escribe letra a letra y guarda un recorte del marco por cada una. */
        async teclear(nombre, campo, texto, marco, { margen = 0, vacia = false } = {}) {
            if (typeof campo === 'string') campo = page.locator(campo).first();
            await campo.evaluate((e) => { for (const x of [e, document.documentElement, document.body]) x.setAttribute('spellcheck', 'false'); }); await campo.click(); if (vacia) await campo.fill('');
            await page.mouse.move(ancho - 3, 3); await page.waitForTimeout(260);
            const c = await g.caja(marco || campo);
            const clip = { x: Math.floor(c.x - margen), y: Math.floor(c.y - margen), width: Math.ceil(c.w + 2 * margen), height: Math.ceil(c.h + 2 * margen) }, cuadros = [];
            const foto = async (i) => { const f = `${nombre}-${i}.png`; await page.screenshot({ path: path.join(salida, f), clip }); cuadros.push(`${id}/${f}`); };
            await foto(0);
            for (let i = 0; i < texto.length; i++) { await page.keyboard.type(texto[i]); await page.waitForTimeout(30); await foto(i + 1); }
            datos.tecleos[nombre] = { x: clip.x, y: clip.y, w: clip.width, h: clip.height, texto, cuadros }; console.log('tecleo', nombre, texto);
        },
        /** Añade a lo grabado antes solo los estados de ahora (para repetir una parte). */
        une(viejo) { datos.estados = { ...viejo.estados, ...datos.estados }; datos.tecleos = { ...viejo.tecleos, ...datos.tecleos }; g.guarda(); },
        guarda() { fs.writeFileSync(path.join(salida, 'datos.json'), JSON.stringify(datos)); console.log('guardado', id, Object.keys(datos.estados).length, 'estados,', Object.keys(datos.tecleos).length, 'tecleos'); },
        async fin() { if (errores.length) console.log('ERRORES DE PÁGINA', [...new Set(errores)].slice(0, 4)); await browser.close(); },
    };
    if (id) g.empezar(id);
    return g;
}
/** Corre una grabación; si falla, deja una foto de cómo quedó la pantalla. */
function correr(op, fn) {
    let g = null;
    (async () => { g = await grabar(op); await fn(g); await g.fin(); })().catch(async (e) => {
        console.error('FALLO', String(e).slice(0, 900)); if (g) await g.page.screenshot({ path: path.join(AQUI, 'fallo.jpg'), type: 'jpeg', quality: 60, scale: 'css' }).catch(() => {}); process.exit(1);
    });
}
module.exports = { grabar, correr };
