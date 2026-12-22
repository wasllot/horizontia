// El director: convierte un guion corto (guiones/<id>.cjs) en los tiempos que dibuja el motor. Un guion se lee como una lista de acciones:
//   v.mundo('inicio'); v.texto('…'); v.plano('cabecera'); v.foco('urgente'); v.clic('revisar'); v.dialogo('equipo', 'dialogo'); v.estado('aceptado');
const fs = require('fs');
const path = require('path');

const AQUI = __dirname;
const CX = 960, CY = 640, W = 1920, H = 1080, FRANJA = 226;   // el mismo escenario que motor/src/marca.tsx; FRANJA: alto del titular
const leer = (id) => JSON.parse(fs.readFileSync(path.join(AQUI, 'capturas', id, 'datos.json'), 'utf8'));

function director(id, primero = id) {
    let datos = primero ? leer(primero) : { estados: {}, tecleos: {} };
    const T = { id, fps: Number(process.env.FPS || 30), frames: 0, base: 'http://127.0.0.1:8137/', textos: [], mundos: [], graficas: [], cierre: null, portada: null, secciones: [], pasos: 0, voz: [] };
    // La voz: cada rótulo puede llevar su frase (`di`). Si ya está grabada (voz/<id>.json) manda su duración; si no, se estima por las letras.
    const fv = path.join(AQUI, 'voz', `${id}.json`), VOZ = fs.existsSync(fv) ? JSON.parse(fs.readFileSync(fv, 'utf8')) : {}; const DICHO = [];
    const larga = (i) => VOZ[DICHO[i]]?.dur ?? DICHO[i].length / 15.2;
    let t = 0, m = null, est = null, cam = null, signo = 1, cur = null, gr = null;
    const r2 = (n) => Math.round(n * 1000) / 1000;

    const centro = (r) => ({ x: r.x + r.w / 2, y: r.y + r.h / 2 });
    /** Una pieza por su nombre en el estado actual, 'estado.pieza' para otro estado, varias (['a','b'] → la caja que las junta) o una caja. */
    const rect = (q) => {
        if (Array.isArray(q)) {
            const rs = q.map(rect); const x = Math.min(...rs.map((r) => r.x)), y = Math.min(...rs.map((r) => r.y));
            return { x, y, w: Math.max(...rs.map((r) => r.x + r.w)) - x, h: Math.max(...rs.map((r) => r.y + r.h)) - y };
        }
        if (typeof q === 'object') return q;
        const [a, b] = q.includes('.') ? q.split('.') : [est, q];
        const r = datos.estados[a]?.rects?.[b];
        if (!r) throw new Error(`${id}: no hay caja «${b}» en el estado «${a}»`);
        return r;
    };
    const E = (nombre) => { const e = datos.estados[nombre]; if (!e) throw new Error(`${id}: no hay estado «${nombre}»`); return e; };
    const cierraPlano = () => { if (m?.planos.length) m.planos[m.planos.length - 1].hasta = r2(t + 1.2); };
    /** Un rótulo se queda al menos lo que tarda en decirse en voz alta: si las acciones acabaron antes, la cámara sigue derivando hasta entonces. */
    const dejaLeer = () => { const u = T.textos[T.textos.length - 1]; if (!u || u.t1 !== null) return; const n = u.texto.split(' ').length; const min = u.voz === undefined ? Math.max(2.6, n / 2.4) : larga(u.voz) + 0.62; if (t < u.t0 + min) t = u.t0 + min; };
    const cierraTexto = () => { const u = T.textos[T.textos.length - 1]; if (u && u.t1 === null) u.t1 = r2(t + 0.16); };

    const v = {
        get t() { return t; }, rect, datos: () => datos,
        usar(otro) { datos = leer(otro); return v; },
        /** Un trozo de una fila ancha: `dx` desde su borde y `w` de ancho. */
        parte(q, dx, w, dy = 0, h) { const r = rect(q); return { x: r.x + dx, y: r.y + dy, w, h: h ?? r.h - dy }; },
        espera(s) { t += s; return v; },
        /** La apertura con el título del tutorial (`|` parte la línea) y cuántos pasos tiene. */
        portada(numero, titulo, sub, { dur = 2.7, pasos = 0, di } = {}) { if (di) { const t0 = t; v.dice(di); dur = Math.max(dur, t - t0); t = t0; } T.portada = { t1: r2(t + dur), numero, titulo, sub }; T.pasos = pasos; t += dur + 0.1; return v; },
        /** Empieza un paso: el contador de arriba avanza. */
        seccion(nombre) { dejaLeer(); T.secciones.push({ t: r2(t), n: T.secciones.length + 1, nombre }); return v; },

        /** Una página nueva: la anterior se va y esta entra. */
        mundo(estado, { entra = m || gr ? 'lado' : 'vuelo', sale = 'lado', en, ...op } = {}) {
            const e = E(estado);
            if (gr) { gr.t1 = r2(t + 0.3); gr = null; t += 0.2; }
            if (m) { m.t1 = r2(t + 0.55); m.sale = { tipo: sale, dur: 0.55 }; cierraPlano(); if (m.cursor.length && !m.cursorFin) m.cursorFin = r2(t); t += 0.12; }
            est = estado; cur = null;
            m = { t0: r2(t), t1: 1e9, w: e.w, h: e.h, entra: { tipo: entra, dur: entra === 'vuelo' ? 1.5 : 1.05 }, sale: { tipo: 'atras', dur: 0.5 }, capas: [{ src: e.src, t: 0, dur: 0.01, w: e.w, h: e.h }], tecleos: [], planos: [], foco: [], brotes: [], dialogos: [], pulsos: [], cursor: [], clics: [], cursorFin: null };
            T.mundos.push(m); cam = null;
            if (datos.telefono) { m.telefono = true; if (!en) { v.plano({ x: 0, y: -50, w: 390, h: 910 }, { zoom: 1.4, rx: 14, ry: 12 * signo, rz: -2.5 * signo, avanza: 0, ...op }); return v; } }
            v.plano(en || { x: 0, y: 0, w: e.w, h: Math.min(e.h, e.w * 0.56) }, { zoom: 1.16, rx: 12, ry: 6 * signo, rz: -1.2 * signo, avanza: 0, ...op });
            return v;
        },
        /** Lleva la cámara a una pieza. `llena`: qué parte del ancho del cuadro ocupa; `max`: hasta dónde acerca. */
        plano(q, { trans = 1.1, llena = 0.86, max = 1.85, alto = 740, rx = 3, ry = 4 * signo, rz = 0, dx = 0, dy = 0, avanza = 0.72, zoom, libre = false } = {}) {
            const r = rect(q), c = centro(r);
            const z = zoom ?? Math.min(max, (W * llena) / r.w, alto / r.h);
            // La página no deja un hueco bajo el titular: su borde de arriba queda a la altura de 600 px o más arriba (y el de abajo, si es larga, no sube de 1500)
            if (!libre && m.telefono) { c.y = Math.min(c.y, 868 - 790 / z); c.y = Math.max(c.y, -58 + (CY - 610) / z); }
            else if (!libre) { const arriba = (CY - FRANJA) / z; c.y = Math.max(c.y, arriba); if (m.h * z > H - FRANJA) c.y = Math.min(c.y, Math.max(arriba, m.h - (H - CY - 46) / z)); c.x = m.w * z > W - 120 ? Math.min(m.w - (CX - 60) / z, Math.max((CX - 60) / z, c.x)) : m.w / 2; }
            cierraPlano();
            cam = { t: r2(t), trans, cx: r2(c.x + dx), cy: r2(c.y + dy), zoom: r2(z), rx, ry, rz, hasta: r2(t + 6) };
            if (m.planos.length && m.planos[m.planos.length - 1].t === cam.t) m.planos.pop();
            m.planos.push(cam); signo = -signo;
            t += trans * avanza;
            return v;
        },
        /** El área de trabajo a todo lo ancho (sin el menú), desde el borde de arriba de una pieza: para verla trabajar sin que se haga pequeña. */
        vista(q, { h = 500, sube = 14, ...op } = {}) { const r = rect(q); return v.plano({ x: 281, y: Math.max(0, r.y - sube), w: 1134, h }, { max: 1.46, ...op }); },
        /** Los primeros `h` píxeles de una pieza alta. */
        alto(q, h) { const r = rect(q); return { ...r, h: Math.min(r.h, h) }; },
        /** En el teléfono: acerca la cámara a una altura de la pantalla (`y`), o la aleja para verlo entero. */
        cerca(y, op = {}) { return v.plano({ x: 0, y, w: 390, h: 0 }, { zoom: 1.8, trans: 1, rx: 6, avanza: 0.5, ...op }); },
        lejos(op = {}) { return v.plano({ x: 0, y: -50, w: 390, h: 910 }, { zoom: 1.4, trans: 1.05, rx: 9, avanza: 0.5, ...op }); },
        /** El titular de arriba; entre asteriscos, lo que va en color. */
        texto(s, di, op = {}) {
            dejaLeer(); cierraTexto(); if (!s) return v; const u = { t0: r2(T.textos.length ? t + 0.2 : t + 0.15), t1: null, texto: s, ...op }; T.textos.push(u);
            if (di) { u.voz = DICHO.length; DICHO.push(di); T.voz.push({ t: r2(u.t0 + 0.12), i: u.voz, di }); } return v;
        },
        /** Lo que se dice sobre la portada o el cierre, sin rótulo. */
        dice(di, { antes = 0.35, despues = 0.5 } = {}) { const i = DICHO.length; DICHO.push(di); T.voz.push({ t: r2(t + antes), i, di }); t += antes + larga(i) + despues; return v; },
        /** Ilumina una pieza y apaga lo demás. `crece`: además salta hacia quien mira. `viaje`: lo que tarda en llegar desde la anterior. */
        foco(q, { dur = 0.95, dim = 0.5, r = 14, viaje, crece } = {}) {
            m.foco.push({ t: r2(t), rect: q ? rect(q) : null, dim, r, viaje });
            if (crece) v.brota(q, { retraso: 0.12, dur: Math.max(0.3, dur - 0.3), escala: crece, r });
            t += dur; return v;
        },
        sinFoco(dur = 0.25) { m.foco.push({ t: r2(t), rect: null, dim: 0, r: 14 }); t += dur; return v; },
        pulso(q, color) { m.pulsos.push({ t: r2(t), rect: rect(q), color }); return v; },
        cursorA(q, { dur = 0.75, fx = 0.5, fy = 0.55 } = {}) {
            const r = rect(q), p = { x: r.x + r.w * fx, y: r.y + r.h * fy };
            if (!cur) cur = m.telefono ? { x: 300, y: Math.min(800, cam.cy + 380 / cam.zoom) } : { x: cam.cx + 560 / cam.zoom, y: cam.cy + 380 / cam.zoom };
            if (!m.cursor.length || m.cursor[m.cursor.length - 1].t < t - 0.001) m.cursor.push({ t: r2(t), x: r2(cur.x), y: r2(cur.y) });
            m.cursor.push({ t: r2(t + dur), x: r2(p.x), y: r2(p.y) }); cur = p; t += dur; m.cursorFin = null;
            return v;
        },
        clic(q, { pausa = 0.24, ...op } = {}) { v.cursorA(q, op); t += 0.07; m.clics.push(r2(t)); t += pausa; return v; },
        guardaCursor() { if (m.cursor.length) m.cursorFin = r2(t); cur = null; return v; },
        /** La misma página, después de algo: la imagen nueva entra encima; `pulso`: qué piezas cambiaron. */
        estado(nombre, { dur = 0.28, pulso = [], avanza } = {}) {
            const e = E(nombre); est = nombre; m.capas.push({ src: e.src, t: r2(t), dur, w: e.w, h: e.h }); m.h = Math.max(m.h, e.h);
            for (const k of m.tecleos) if (k.t1 > t + dur) k.t1 = r2(t + dur);
            for (const p of pulso) m.pulsos.push({ t: r2(t + 0.05), rect: rect(p) });
            t += avanza ?? dur; return v;
        },
        /** En el teléfono: la página se desliza hasta el estado nuevo (la misma página, más abajo o más arriba). */
        desliza(nombre, { dur = 0.85, avanza } = {}) {
            const e = E(nombre), a = E(est); est = nombre;
            m.capas.push({ src: e.src, t: r2(t), dur, w: e.w, h: e.h, desliza: r2(e.desliz - a.desliz), arriba: Math.min(e.arriba, a.arriba), tapa: e.arriba, abajo: Math.min(e.abajo, a.abajo) });
            for (const k of m.tecleos) if (k.t1 > t) k.t1 = r2(t);
            t += avanza ?? dur; return v;
        },
        dialogo(nombre, pieza, { avanza = 0.6 } = {}) {
            const e = E(nombre); v.sinFoco(0); est = nombre;
            m.dialogos.push({ t0: r2(t), t1: 1e9, src: e.src, W: e.w, H: e.h, rect: rect(pieza) }); t += avanza; return v;
        },
        /** El mismo diálogo, después de algo: el nuevo entra encima sin volver a saltar. */
        sigue(nombre, pieza = 'panel', { avanza = 0.25 } = {}) {
            const e = E(nombre); for (const p of m.dialogos) if (p.t1 > 1e8) { p.t1 = r2(t + 0.24); p.corte = true; } est = nombre;
            m.dialogos.push({ t0: r2(t), t1: 1e9, src: e.src, W: e.w, H: e.h, rect: rect(pieza), suave: true }); t += avanza; return v;
        },
        /** Escribir dentro de un diálogo: el tecleo se capturó con el diálogo entero. */
        tecleaD(nombre, { cps = 9, antes = 0.1, despues = 0.12 } = {}) {
            const k = datos.tecleos[nombre]; if (!k) throw new Error(`${id}: no hay tecleo «${nombre}»`);
            const vivos = m.dialogos.filter((p) => p.t1 > 1e8), base = vivos.find((p) => !p.dentro) || vivos[0], dentro = k.w * k.h < 0.6 * base.rect.w * base.rect.h; if (!dentro) for (const p of vivos) { p.t1 = r2(t + 0.24); p.corte = true; } const t0 = t; t += antes;   // `dentro`: solo se capturó la casilla, el diálogo sigue detrás
            const cuadros = k.cuadros.map((src, i) => ({ src, t: r2(i === 0 ? t0 : t + (i - 1) / cps) })); t += (k.cuadros.length - 1) / cps + despues;
            m.dialogos.push({ t0: r2(t0), t1: 1e9, src: '', W: 0, H: 0, rect: { x: k.x, y: k.y, w: k.w, h: k.h }, suave: true, dentro, cuadros }); return v;
        },
        cierra(nuevo, op = {}) { for (const p of m.dialogos) if (p.t1 > 1e8) { p.t1 = r2(t); if (p.dentro) p.corte = true; } if (nuevo) v.estado(nuevo, { dur: 0.22, ...op }); t += 0.12; return v; },
        teclea(nombre, { cps = 9, antes = 0.1, despues = 0.12, desde } = {}) {       // `desde`: la casilla se ve vacía desde ese momento (la captura de fondo ya la trae llena)
            const k = datos.tecleos[nombre]; if (!k) throw new Error(`${id}: no hay tecleo «${nombre}»`);
            const t0 = desde ?? t; t += antes;
            const cuadros = k.cuadros.map((src, i) => ({ src, t: r2(i === 0 ? t0 : t + (i - 1) / cps) }));
            t += (k.cuadros.length - 1) / cps + despues;
            m.tecleos.push({ x: k.x, y: k.y, w: k.w, h: k.h, t0: r2(t0), t1: 1e9, cuadros }); return v;
        },
        /** Una pieza salta hacia quien mira y vuelve. `a`: a qué punto del cuadro (px del video); si no, se queda en su sitio y crece. */
        brota(q, { dur = 1.4, escala = 1.25, a, r = 16, giro = 0, retraso = 0, margen = 0, src } = {}) {
            let c = rect(q); if (margen) c = { x: c.x - margen, y: c.y - margen, w: c.w + 2 * margen, h: c.h + 2 * margen };
            const e = E(src || est), p = centro(c);
            const d = a ? { x: cam.cx + (a.x - CX) / cam.zoom, y: cam.cy + (a.y - CY) / cam.zoom } : p;
            const esc = a?.ancho ? a.ancho / cam.zoom / c.w : escala;
            m.brotes.push({ t0: r2(t + retraso), t1: r2(t + retraso + dur), src: e.src, W: e.w, H: e.h, rect: c, escala: r2(esc), ax: r2(d.x), ay: r2(d.y), r, giro }); return v;
        },
        /** Varias piezas salen de la pantalla y se ordenan en columna, grandes, una tras otra. */
        columna(piezas, { paso = 0.3, queda = 1.6, ancho = 760, alto = 128, y0, escalaMax = 3, r = 40, margen = 0, igual = true } = {}) {
            const n = piezas.length, arriba = y0 ?? CY - ((n - 1) * alto) / 2;
            const cajas = piezas.map(rect); const wMax = Math.max(...cajas.map((c) => c.w));
            v.foco({ x: cam.cx - 1, y: cam.cy - 1, w: 2, h: 2 }, { dur: 0, dim: 0.62 }); m.foco[m.foco.length - 1].oculto = true;
            piezas.forEach((p, i) => {
                const c = cajas[i], esc = igual ? Math.min(escalaMax, ancho / wMax) : Math.min(escalaMax, ancho / c.w);
                const wPx = c.w * esc;
                v.brota(p, { retraso: i * paso, dur: (n - 1 - i) * paso + queda, a: { x: CX - (igual ? (ancho - wPx) / 2 : 0), y: arriba + i * alto, ancho: wPx }, r, margen });
            });
            t += (n - 1) * paso + queda; v.sinFoco(0.4); return v;
        },
        /** Un gráfico que explica el concepto (motor/src/Graficas.tsx): la página se va de lado y él ocupa el escenario. `paso(n)` hace entrar su parte n. */
        grafica(tipo, datosG, { avanza = 1.6 } = {}) {
            if (m) { m.t1 = r2(t + 0.55); m.sale = { tipo: 'lado', dur: 0.55 }; cierraPlano(); if (m.cursor.length && !m.cursorFin) m.cursorFin = r2(t); m = null; t += 0.25; }
            if (gr) { gr.t1 = r2(t + 0.4); t += 0.25; }
            gr = { t0: r2(t > 0 ? t : -0.7), t1: 1e9, tipo, datos: datosG, pasos: [] }; T.graficas.push(gr); t += avanza; return v;
        },
        paso(n, avanza = 1.4) { gr.pasos.push({ n, t: r2(t) }); t += avanza; return v; },
        /** Imágenes sueltas (las hojas de un PDF) como una página más. */
        hoja(src, w, h, op = {}) { datos = { ...datos, estados: { ...datos.estados, [src]: { src, w, h, rects: op.piezas || {} } } }; v.mundo(src, { entra: 'sube', sale: 'atras', ...op }); m.hoja = true; return v; },
        cierre(dur = 3.2, di) { dejaLeer(); cierraTexto(); cierraPlano(); T.cierre = { t: r2(t) }; if (gr) { gr.t1 = r2(t + 1); gr = null; } if (m) { m.t1 = r2(t + 1.1); m.sale = { tipo: 'atras', dur: 0.9 }; } const t0 = t; if (di) v.dice(di, { antes: 0.7, despues: 1.2 }); t = Math.max(t, t0 + dur); return v; },

        guardar() {
            cierraTexto(); if (T.secciones.length !== T.pasos) throw new Error(`${id}: ${T.secciones.length} pasos y se anunciaron ${T.pasos}`);
            for (const x of T.textos) if (x.texto.replace(/\*/g, '').length > 54) console.log(`   LARGO (${x.texto.length}): ${x.texto}`); T.frames = Math.ceil(t * T.fps);
            for (const g of T.graficas) if (g.t1 > 1e8) g.t1 = r2(t + 1);
            for (const w of T.mundos) {
                for (const k of [...w.tecleos, ...w.dialogos, ...w.brotes]) if (k.t1 > 1e8) k.t1 = w.t1;
                if (w.t1 > 1e8) w.t1 = r2(t + 1);
            }
            for (const x of T.voz) Object.assign(x, VOZ[x.di] || {}); const mudas = T.voz.filter((x) => !x.archivo).length; if (mudas) console.log(`   ${mudas} de ${T.voz.length} frases sin grabar (python3 narra.py ${id})`);
            fs.mkdirSync(path.join(AQUI, 'narra'), { recursive: true }); if (DICHO.length) fs.writeFileSync(path.join(AQUI, 'narra', `${id}.json`), JSON.stringify(DICHO, null, 1));
            fs.mkdirSync(path.join(AQUI, 'tiempos'), { recursive: true });
            fs.writeFileSync(path.join(AQUI, 'tiempos', `${id}.json`), JSON.stringify(T));
            const mm = (s) => `${Math.floor(s / 60)}:${(s % 60).toFixed(1).padStart(4, '0')}`;
            const lineas = T.textos.map((x) => `${mm(x.t0)} – ${mm(x.t1)}   ${x.texto.replace(/\*/g, '')}`);
            if (T.cierre) lineas.push(`${mm(T.cierre.t)} – ${mm(t)}   (cierre: logo y cuantica.agency)`);
            fs.writeFileSync(path.join(AQUI, 'tiempos', `${id}.txt`), lineas.join('\n') + '\n');
            console.log(`${id}: ${t.toFixed(1)} s, ${T.frames} cuadros\n` + lineas.join('\n'));
            return T;
        },
    };
    return v;
}

module.exports = { director, leer };
if (require.main === module) for (const id of process.argv.slice(2)) { const f = [path.join(AQUI, 'guiones', `${id}.cjs`), path.join(AQUI, 'guiones/cortos', `${id}.cjs`)].find((x) => fs.existsSync(x)); require(f)(director); }
