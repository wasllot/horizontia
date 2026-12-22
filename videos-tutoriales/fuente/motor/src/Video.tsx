// Motor de los videos de pantallas: dibuja un guion ya resuelto en tiempos (lo escribe director.cjs). Todo son segundos y px de la página capturada.
import React, { useEffect, useState } from 'react';
import { AbsoluteFill, Easing, Img, continueRender, delayRender, staticFile, useCurrentFrame, useVideoConfig } from 'remotion';
import { AZUL, Agency, CIAN, CX, CY, Emblema, FONDO, HERO, MORADO, Palabra, ROTULOS, TINTA, TITULOS } from './marca';
import { Graficas, Grafica } from './Graficas';

export type Rect = { x: number; y: number; w: number; h: number };
type Capa = { src: string; t: number; dur: number; w: number; h: number; desliza?: number; arriba?: number; tapa?: number; abajo?: number };
type Tecleo = Rect & { t0: number; t1: number; cuadros: { t: number; src: string }[] };
type Plano = { t: number; trans: number; cx: number; cy: number; zoom: number; rx: number; ry: number; rz: number; hasta: number };
type Foco = { t: number; rect: Rect | null; dim: number; r: number; oculto?: boolean; viaje?: number };
type Brote = { t0: number; t1: number; src: string; W: number; H: number; rect: Rect; escala: number; ax: number; ay: number; r: number; giro: number };
type Dialogo = { t0: number; t1: number; src: string; W: number; H: number; rect: Rect; suave?: boolean; corte?: boolean; dentro?: boolean; cuadros?: { t: number; src: string }[] };
type Pulso = { t: number; rect: Rect; color?: string };
type Entrada = { tipo: string; dur: number };
export type Mundo = {
    t0: number; t1: number; w: number; h: number; hoja?: boolean; telefono?: boolean; entra: Entrada; sale: Entrada;
    capas: Capa[]; tecleos: Tecleo[]; planos: Plano[]; foco: Foco[]; brotes: Brote[]; dialogos: Dialogo[]; pulsos: Pulso[];
    cursor: { t: number; x: number; y: number }[]; clics: number[]; cursorFin: number | null;
};
export type Guion = {
    id: string; fps: number; frames: number; base: string; textos: { t0: number; t1: number; texto: string; centro?: boolean }[]; mundos: Mundo[]; graficas?: Grafica[]; cierre: { t: number } | null;
    portada?: { t1: number; titulo: string; sub?: string; numero: string } | null; secciones?: { t: number; n: number; nombre: string }[]; pasos?: number;
};

const ACENTO = CIAN;
const suave = Easing.bezier(0.62, 0.02, 0.14, 1);            // la curva de la cámara: arranca pronto y frena largo
const salida = Easing.bezier(0.16, 1, 0.3, 1);
const entrada = Easing.bezier(0.6, 0, 0.9, 0.4);
const cl = (v: number, a = 0, b = 1) => Math.min(b, Math.max(a, v));
const mix = (a: number, b: number, p: number) => a + (b - a) * p;
/** Un resorte corto: llega, se pasa un poco y vuelve. */
const resorte = (p: number) => { const x = cl(p); return x >= 1 ? 1 : 1 - Math.pow(2, -9 * x) * Math.cos(x * 7.2); };

// ── Cámara ──────────────────────────────────────────────────────────────────────────────────────
function pose(p: Plano, t: number) {
    const q = cl((t - p.t) / Math.max(0.01, p.hasta - p.t));  // la deriva: la cámara nunca se queda quieta del todo
    return { cx: p.cx, cy: p.cy, zoom: p.zoom * (1 + 0.035 * q), rx: p.rx * (1 - 0.35 * q), ry: p.ry * (1 - 0.7 * q), rz: p.rz * (1 - 0.5 * q) };
}
function camara(planos: Plano[], t: number) {
    let c = pose(planos[0], t);
    for (let i = 1; i < planos.length; i++) {
        const p = planos[i];
        if (t < p.t) break;
        const b = pose(p, t);
        const e = suave(cl((t - p.t) / p.trans));
        const lejos = Math.hypot(b.cx - c.cx, b.cy - c.cy) * Math.min(b.zoom, c.zoom) / 1000;
        const hundido = Math.min(0.2, 0.09 * lejos) * Math.sin(Math.PI * e);
        c = {
            cx: mix(c.cx, b.cx, e), cy: mix(c.cy, b.cy, e), zoom: Math.exp(mix(Math.log(c.zoom), Math.log(b.zoom), e)) * (1 - hundido),
            rx: mix(c.rx, b.rx, e) + hundido * 26, ry: mix(c.ry, b.ry, e), rz: mix(c.rz, b.rz, e),
        };
    }
    return c;
}

const Recorte: React.FC<{ src: string; W: number; H: number; rect: Rect; r: number }> = ({ src, W, H, rect, r }) => (
    <div style={{ position: 'absolute', left: 0, top: 0, width: rect.w, height: rect.h, overflow: 'hidden', borderRadius: r, background: '#fff' }}>
        <Img decoding="sync" src={src} style={{ position: 'absolute', left: -rect.x, top: -rect.y, width: W, height: H, maxWidth: 'none' }} />
    </div>
);

const Cursor: React.FC<{ m: Mundo; t: number; zoom: number }> = ({ m, t, zoom }) => {
    const k = m.cursor;
    if (!k.length || t < k[0].t - 0.01) return null;
    let x = k[0].x, y = k[0].y;
    for (let i = 1; i < k.length; i++) {
        const a = k[i - 1], b = k[i];
        if (t <= a.t) break;
        const p = suave(cl((t - a.t) / Math.max(0.01, b.t - a.t)));
        const arco = Math.sin(Math.PI * p) * 0.09;
        x = mix(a.x, b.x, p) - (b.y - a.y) * arco; y = mix(a.y, b.y, p) + (b.x - a.x) * arco;
    }
    const aparece = cl((t - k[0].t) / 0.25), va = m.cursorFin ? 1 - cl((t - m.cursorFin) / 0.3) : 1;
    let hunde = 1; const ondas: React.ReactNode[] = [];
    for (const c of m.clics) {
        const p = (t - c) / 0.3;
        if (p > -0.35 && p < 1) hunde = 1 - 0.2 * Math.sin(Math.PI * cl((p + 0.35) / 1.35));
        const q = (t - c) / 0.65;
        if (q > 0 && q < 1) {
            const e = salida(q);
            ondas.push(<div key={c} style={{ position: 'absolute', left: -90, top: -90, width: 180, height: 180, borderRadius: 999, border: `${7 * (1 - e) + 1}px solid ${AZUL}`, background: `rgba(54,110,245,${0.3 * (1 - e)})`, transform: `scale(${0.12 + 0.88 * e})`, opacity: 1 - q * q }} />);
        }
    }
    return (
        <div style={{ position: 'absolute', left: 0, top: 0, transform: `translate3d(${x}px, ${y}px, 130px) scale(${1 / zoom})`, transformOrigin: '0 0', opacity: aparece * va }}>
            {ondas}
            {m.telefono ? <div style={{ position: 'absolute', left: -39, top: -39, width: 78, height: 78, borderRadius: 999, background: 'rgba(10,32,41,.34)', border: '4px solid rgba(255,255,255,.92)', boxShadow: '0 8px 22px rgba(16,6,54,.45)', transform: `scale(${hunde * hunde})` }} /> : <svg width={64} height={64} viewBox="0 0 24 24" style={{ position: 'absolute', left: -11, top: -6, transform: `scale(${hunde})`, transformOrigin: '17% 10%', filter: 'drop-shadow(0 8px 10px rgba(16,6,54,.45))' }}>
                <path d="M4.2 2.6 19.6 12.1a.7.7 0 0 1-.2 1.3l-6.3 1.4-3.4 5.6a.7.7 0 0 1-1.3-.2L3.2 3.4a.7.7 0 0 1 1-.8Z" fill={TINTA} stroke="#fff" strokeWidth={1.5} strokeLinejoin="round" />
            </svg>}
        </div>
    );
};

const Resalte: React.FC<{ foco: Foco[]; t: number; zoom: number; alza?: number }> = ({ foco, t, zoom, alza = 1 }) => {
    let r: Rect | null = null, a = 0, dim = 0, radio = 14, oculto = false;
    for (let i = 0; i < foco.length; i++) {
        const f = foco[i];
        if (t < f.t) break;
        const p = cl((t - f.t) / (f.viaje ?? 0.62)), e = suave(p);
        if (!f.rect) { a = mix(a, 0, cl((t - f.t) / 0.4)); continue; }
        oculto = !!f.oculto;
        if (!r || a < 0.02) {                                 // aparece cerrándose sobre la pieza
            const g = (1 - salida(p)) * 46;
            r = { x: f.rect.x - g, y: f.rect.y - g, w: f.rect.w + 2 * g, h: f.rect.h + 2 * g }; dim = f.dim; radio = f.r; a = cl((t - f.t) / 0.35);
        } else {                                              // o viaja de una pieza a la siguiente
            r = { x: mix(r.x, f.rect.x, e), y: mix(r.y, f.rect.y, e), w: mix(r.w, f.rect.w, e), h: mix(r.h, f.rect.h, e) }; dim = mix(dim, f.dim, e); radio = mix(radio, f.r, e); a = Math.max(a, cl((t - f.t) / 0.35));
        }
    }
    if (!r || a <= 0) return null;
    const m = 11 / zoom;
    const b = 5 / zoom;
    return (
        <div style={{ position: 'absolute', left: 0, top: 0, width: r.w + 2 * m, height: r.h + 2 * m, transform: `translate3d(${r.x - m}px, ${r.y - m}px, ${alza}px)`, borderRadius: radio + 4, opacity: a, background: oculto ? `rgba(24,11,74,${dim})` : undefined, boxShadow: `0 0 0 5000px rgba(24,11,74,${dim})` }}>
            {!oculto && <div style={{ position: 'absolute', inset: -b, borderRadius: radio + 4 + b, border: `${b}px solid ${ACENTO}`, boxShadow: `0 0 ${34 / zoom}px rgba(13,229,252,.55)` }} />}
        </div>
    );
};

/** El cuerpo del teléfono y su barra de arriba (hora, señal y batería); la pantalla va encima, desde y = 0. */
const Telefono: React.FC<{ w: number; h: number }> = ({ w, h }) => (
    <div style={{ position: 'absolute', left: -11, top: -55, width: w + 22, height: h + 66, borderRadius: 52, background: 'linear-gradient(145deg, #22424d, #0b1d24 45%, #16313a)', boxShadow: '0 50px 110px rgba(10,3,40,.62), 0 0 0 1.5px rgba(255,255,255,.2)' }}>
        <div style={{ position: 'absolute', left: 11, top: 11, width: w, height: 60, borderRadius: '41px 41px 0 0', background: '#fff' }}>
            <div style={{ position: 'absolute', left: 30, top: 13, fontFamily: TITULOS, fontWeight: 700, fontSize: 15, color: TINTA }}>9:41</div>
            <div style={{ position: 'absolute', left: w / 2 - 46, top: 9, width: 92, height: 25, borderRadius: 20, background: '#0b1d24' }} />
            <svg width={62} height={14} viewBox="0 0 62 14" style={{ position: 'absolute', right: 26, top: 16 }}>
                {[0, 1, 2, 3].map((i) => <rect key={i} x={i * 5} y={9 - i * 2.6} width={3.4} height={4 + i * 2.6} rx={1} fill={TINTA} />)}
                <rect x={30} y={1.5} width={25} height={11.5} rx={3.6} fill="none" stroke={TINTA} strokeWidth={1.3} /><rect x={32} y={3.5} width={18} height={7.5} rx={2} fill={TINTA} /><rect x={56.6} y={5} width={2} height={4.6} rx={1} fill={TINTA} />
            </svg>
        </div>
    </div>
);

const Plano3D: React.FC<{ m: Mundo; t: number; base: string }> = ({ m, t, base }) => {
    const c = camara(m.planos, t);
    const url = (s: string) => base + s;
    // Entrada y salida de la página entera
    const e = salida(cl((t - m.t0 + (m.entra.tipo === 'vuelo' ? 0.16 : 0)) / m.entra.dur)), f = 1 - e;   // el primer cuadro ya trae la pantalla en camino
    const s = entrada(cl((t - (m.t1 - m.sale.dur)) / m.sale.dur));
    let tx = 0, ty = 0, tz = 0, rx = 0, ry = 0, rz = 0, op = 1;
    if (m.entra.tipo === 'vuelo') { ty = f * 1050; rx = f * 50; rz = f * -6; tz = f * -300; }
    if (m.entra.tipo === 'lado') { tx = f * 2150; ry = f * -44; }
    if (m.entra.tipo === 'sube') { ty = f * 1700; rx = f * 38; }
    if (m.entra.tipo === 'gira') { ry = f * 100; tz = f * -500; op = cl((t - m.t0) / 0.22); }
    if (m.sale.tipo === 'lado') { tx += s * -2250; ry += s * 42; }
    if (m.sale.tipo === 'atras') { tz -= s * 900; op *= 1 - cl(s * 1.25); rx += s * 14; }
    if (m.sale.tipo === 'gira') { ry += s * -95; op *= 1 - cl((s - 0.6) / 0.4); }

    let i0 = 0;
    for (let i = 0; i < m.capas.length; i++) if (t >= m.capas[i].t) i0 = i;
    const actual = m.capas[i0], previa = i0 > 0 && t < actual.t + actual.dur ? m.capas[i0 - 1] : null;

    return (
        <AbsoluteFill style={{ perspective: 2300, perspectiveOrigin: `${CX}px ${CY}px`, opacity: op }}>
            <div style={{ position: 'absolute', left: CX, top: CY, width: 0, height: 0, transformStyle: 'preserve-3d', transform: `translate3d(${tx}px, ${ty}px, ${tz}px) rotateX(${rx}deg) rotateY(${ry}deg) rotateZ(${rz}deg)` }}>
                <div style={{ position: 'absolute', left: 0, top: 0, width: m.w, height: m.h, transformStyle: 'preserve-3d', transformOrigin: '0 0', transform: `rotateX(${c.rx}deg) rotateY(${c.ry}deg) rotateZ(${c.rz}deg) scale(${c.zoom}) translate(${-c.cx}px, ${-c.cy}px)` }}>
                    {m.telefono && <Telefono w={m.w} h={m.h} />}
                    <div style={{ position: 'absolute', inset: 0, borderRadius: m.telefono ? '0 0 40px 40px' : m.hoja ? 6 : 18, overflow: 'hidden', background: m.hoja ? '#fff' : '#f8fafc', boxShadow: m.telefono ? undefined : '0 40px 90px rgba(10,3,40,.55), 0 0 0 1px rgba(255,255,255,.08)' }}>
                        {previa && <Img decoding="sync" src={url(previa.src)} style={{ position: 'absolute', left: 0, top: actual.desliza ? -actual.desliza * suave(cl((t - actual.t) / actual.dur)) : 0, width: previa.w, height: previa.h, maxWidth: 'none' }} />}
                        <Img decoding="sync" key={actual.src} src={url(actual.src)} style={{ position: 'absolute', left: 0, top: previa && actual.desliza ? actual.desliza * (1 - suave(cl((t - actual.t) / actual.dur))) : 0, width: actual.w, height: actual.h, maxWidth: 'none', opacity: previa && !actual.desliza ? cl((t - actual.t) / actual.dur) : 1, clipPath: previa && actual.desliza && actual.tapa ? `inset(${actual.tapa}px 0 0 0)` : undefined }} />
                        {previa && actual.desliza ? <>
                            <div style={{ position: 'absolute', left: 0, top: 0, width: m.w, height: actual.arriba, overflow: 'hidden' }}><Img decoding="sync" src={url(previa.src)} style={{ position: 'absolute', left: 0, top: 0, width: previa.w, height: previa.h, maxWidth: 'none' }} /></div>
                            {/* La franja que se queda fija al bajar (buscador, fecha) y que la pantalla anterior aún no tenía: aparece sobre el final */}
                            {(actual.tapa || 0) > (actual.arriba || 0) && <div style={{ position: 'absolute', left: 0, top: 0, width: m.w, height: actual.tapa, overflow: 'hidden', opacity: cl(((t - actual.t) / actual.dur - 0.35) / 0.45) }}><Img decoding="sync" src={url(actual.src)} style={{ position: 'absolute', left: 0, top: 0, width: actual.w, height: actual.h, maxWidth: 'none' }} /></div>}
                            <div style={{ position: 'absolute', left: 0, bottom: 0, width: m.w, height: actual.abajo, overflow: 'hidden' }}><Img decoding="sync" src={url(actual.src)} style={{ position: 'absolute', left: 0, bottom: 0, width: actual.w, height: actual.h, maxWidth: 'none' }} /></div>
                        </> : null}
                        {m.tecleos.filter((k) => t >= k.t0 && t < k.t1).map((k) => {
                            let q = k.cuadros[0]; for (const x of k.cuadros) if (t >= x.t) q = x;
                            return <Img decoding="sync" key={k.t0} src={url(q.src)} style={{ position: 'absolute', left: k.x, top: k.y, width: k.w, height: k.h, maxWidth: 'none' }} />;
                        })}
                    </div>
                    <Resalte foco={m.foco} t={t} zoom={c.zoom} alza={m.dialogos.some((d) => t >= d.t0 && t <= d.t1 + 0.1) ? 60 : 1} />
                    {m.pulsos.filter((p) => t >= p.t && t < p.t + 1).map((p, i) => {
                        const q = salida(cl((t - p.t) / 0.95)), g = 16 * q, col = p.color || ACENTO;
                        return <div key={i} style={{ position: 'absolute', left: 0, top: 0, width: p.rect.w + 2 * g, height: p.rect.h + 2 * g, transform: `translate3d(${p.rect.x - g}px, ${p.rect.y - g}px, 2px)`, borderRadius: 14 + g / 2, border: `${mix(5, 1, q) / c.zoom}px solid ${col}`, background: col, opacity: 1, mixBlendMode: 'normal', ...({ WebkitMaskImage: 'none' } as object), backgroundColor: `${col}${Math.round(cl(0.24 * (1 - q)) * 255).toString(16).padStart(2, '0')}`, borderColor: `${col}${Math.round(cl(1 - q) * 255).toString(16).padStart(2, '0')}` }} />;
                    })}
                    {(() => {
                        // El fondo se apaga una sola vez aunque un diálogo se convierta en otro
                        let v = 0;
                        for (const d of m.dialogos) if (t >= d.t0 && t <= d.t1 + 0.4) v = Math.max(v, (d.suave ? 1 : cl((t - d.t0) / 0.3)) * (d.corte ? (t <= d.t1 ? 1 : 0) : 1 - cl((t - d.t1) / 0.34)));
                        return v > 0 ? <div style={{ position: 'absolute', left: -4000, top: -4000, width: 10000, height: 10000, background: 'rgba(24,11,74,.6)', opacity: v, transform: 'translateZ(3px)' }} /> : null;
                    })()}
                    {m.dialogos.map((d, i) => {
                        if (t < d.t0 || t > d.t1 + (d.corte ? 0 : 0.4)) return null;
                        const a = d.suave ? 1 : resorte((t - d.t0) / 0.75), z = d.corte ? 0 : entrada(cl((t - d.t1) / 0.34)), v = cl((t - d.t0) / (d.suave ? 0.22 : 0.3)) * (d.corte ? 1 : 1 - cl((t - d.t1) / 0.34));
                        let q: string | null = null; if (d.cuadros) { q = d.cuadros[0].src; for (const x of d.cuadros) if (t >= x.t) q = x.src; }
                        return (
                            <div key={i} style={{ position: 'absolute', left: 0, top: 0, width: d.rect.w, height: d.rect.h, transformOrigin: '50% 50%', transform: `translate3d(${d.rect.x}px, ${d.rect.y + (1 - a) * 120 + z * 60}px, ${40 + i * 0.5}px) rotateX(${(1 - a) * -24}deg) scale(${mix(0.8, 1, a) * (1 - 0.12 * z)})`, opacity: v, borderRadius: 16, boxShadow: d.dentro ? 'none' : d.suave ? undefined : '0 50px 110px rgba(10,3,40,.6)' }}>
                                {q ? <div style={{ position: 'absolute', inset: 0, borderRadius: d.dentro ? 4 : 16, overflow: 'hidden' }}><Img decoding="sync" src={url(q)} style={{ width: d.rect.w, height: d.rect.h, display: 'block', maxWidth: 'none' }} /></div> : <Recorte src={url(d.src)} W={d.W} H={d.H} rect={d.rect} r={16} />}
                            </div>
                        );
                    })}
                    {m.brotes.map((b, i) => {
                        if (t < b.t0 || t > b.t1 + 0.5) return null;
                        const a = resorte((t - b.t0) / 0.8), z = suave(cl((t - b.t1) / 0.5)), p = a * (1 - z);
                        const x = mix(b.rect.x + b.rect.w / 2, b.ax, p), y = mix(b.rect.y + b.rect.h / 2, b.ay, p), esc = mix(1, b.escala, p);
                        return (
                            <div key={i} style={{ position: 'absolute', left: 0, top: 0, width: b.rect.w, height: b.rect.h, transformOrigin: '50% 50%', transform: `translate3d(${x - b.rect.w / 2}px, ${y - b.rect.h / 2}px, ${50 * p + i * 0.5}px) rotateZ(${b.giro * p}deg) scale(${esc})`, borderRadius: b.r, boxShadow: `0 ${26 * p}px ${60 * p}px rgba(10,3,40,${0.5 * p}), 0 0 0 ${1.5 * p}px rgba(13,229,252,${0.9 * p})`, opacity: cl((t - b.t0) / 0.12) }}>
                                <Recorte src={url(b.src)} W={b.W} H={b.H} rect={b.rect} r={b.r} />
                            </div>
                        );
                    })}
                    <Cursor m={m} t={t} zoom={c.zoom} />
                </div>
            </div>
        </AbsoluteFill>
    );
};

const Titular: React.FC<{ t: number; t0: number; t1: number; texto: string }> = ({ t, t0, t1, texto }) => {
    if (t < t0 || t > t1 + 0.05) return null;
    let acento = false;
    const palabras = texto.split(' ').map((p) => {
        const abre = p.startsWith('*'), limpio = p.replace(/\*/g, '');
        if (abre) acento = true;
        const mia = acento;
        if (/\*[.,;:?]?$/.test(p) && (p.length > 1)) acento = false;
        return { p: limpio, mia };
    });
    const s = entrada(cl((t - (t1 - 0.28)) / 0.28)), tam = 56;
    return (
        <div style={{ position: 'absolute', left: 84, top: 94, width: 1560, whiteSpace: 'nowrap', fontFamily: TITULOS, fontWeight: 700, fontSize: tam, lineHeight: 1.12, letterSpacing: '-0.018em', color: '#fff', opacity: 1 - s, transform: `translateY(${-26 * s}px)` }}>
            {palabras.map((w, i) => {
                const e = salida(cl((t - t0 - i * 0.04) / 0.7));
                return (
                    <React.Fragment key={i}>
                        <span style={{ display: 'inline-block', overflow: 'hidden', verticalAlign: 'top', paddingBottom: tam * 0.2, marginBottom: -tam * 0.2, paddingRight: 3, marginRight: -3 }}>
                            <span style={{ display: 'inline-block', transform: `translateY(${(1 - e) * 118}%)`, color: w.mia ? ACENTO : '#fff' }}>{w.p}</span>
                        </span>{' '}
                    </React.Fragment>
                );
            })}
        </div>
    );
};

/** Encima del titular: en qué paso va el tutorial. */
const Pasos: React.FC<{ g: Guion; t: number }> = ({ g, t }) => {
    const ss = g.secciones || [], total = g.pasos || 0;
    let k = -1; ss.forEach((x, i) => { if (t >= x.t) k = i; });
    if (k < 0 || !total) return null;
    const x = ss[k], q = salida(cl((t - x.t) / 0.6)), fin = g.cierre ? 1 - cl((t - g.cierre.t) / 0.3) : 1, sig = ss[k + 1]?.t ?? g.cierre?.t ?? x.t + 10;
    return (
        <div style={{ position: 'absolute', left: 86, top: 54, display: 'flex', alignItems: 'center', gap: 22, opacity: fin * (k === 0 ? q : 1) }}>
            <div style={{ display: 'flex', gap: 7 }}>
                {Array.from({ length: total }, (_, i) => <div key={i} style={{ width: 44, height: 6, borderRadius: 6, background: 'rgba(255,255,255,.2)', overflow: 'hidden' }}><div style={{ width: '100%', height: '100%', borderRadius: 6, background: ACENTO, transformOrigin: '0 0', transform: `scaleX(${i + 1 < x.n ? 1 : i + 1 === x.n ? cl((t - x.t) / Math.max(0.5, sig - x.t)) : 0})` }} /></div>)}
            </div>
            <div style={{ fontFamily: ROTULOS, fontWeight: 600, fontSize: 21, letterSpacing: '0.13em', textTransform: 'uppercase', color: 'rgba(255,255,255,.78)', opacity: q, transform: `translateX(${(1 - q) * 18}px)`, whiteSpace: 'nowrap' }}>Paso {x.n} de {total}<span style={{ color: ACENTO, padding: '0 12px' }}>·</span>{x.nombre}</div>
        </div>
    );
};

/** La apertura: el título del tutorial sobre el degradado de la marca, con la C trazándose. */
const Portada: React.FC<{ p: NonNullable<Guion['portada']>; t: number }> = ({ p, t }) => {
    if (t > p.t1 + 0.75) return null;
    const s = suave(cl((t - p.t1) / 0.75)), a = salida(cl((t + 0.25) / 1)), lineas = p.titulo.split('|');
    return (
        <AbsoluteFill style={{ clipPath: s > 0 ? `inset(0 ${s * 100}% 0 0)` : undefined }}>
            <AbsoluteFill style={{ background: HERO }} />
            <div style={{ position: 'absolute', right: -400 - s * 260, top: -70, transform: `rotate(${-7 + t * 2.2}deg) scale(${1 + t * 0.012})`, transformOrigin: '55% 50%' }}><Emblema alto={1220} p={(t + 0.7) / 1.5} /></div>
            <div style={{ position: 'absolute', left: 130, top: 0, bottom: 0, width: 1050, display: 'flex', flexDirection: 'column', justifyContent: 'center', transform: `translateX(${-s * 200}px)` }}>
                <div style={{ alignSelf: 'flex-start', background: TINTA, color: '#fff', fontFamily: ROTULOS, fontWeight: 600, fontSize: 25, letterSpacing: '0.13em', textTransform: 'uppercase', borderRadius: 60, padding: '17px 34px', opacity: a, transform: `translateY(${(1 - a) * 30}px)` }}>{p.numero}</div>
                <div style={{ marginTop: 40, fontFamily: TITULOS, fontWeight: 700, fontSize: 112, lineHeight: 1.03, letterSpacing: '-0.028em', color: '#fff' }}>
                    {lineas.map((l, i) => { const e = salida(cl((t + 0.5 - i * 0.1) / 0.95)); return <div key={i} style={{ overflow: 'hidden', paddingBottom: 18, marginBottom: -18, whiteSpace: 'nowrap' }}><div style={{ transform: `translateY(${(1 - e) * 112}%)` }}>{l}</div></div>; })}
                </div>
                {p.sub && <div style={{ marginTop: 40, fontFamily: TITULOS, fontWeight: 500, fontSize: 40, lineHeight: 1.3, color: TINTA, opacity: salida(cl((t + 0.1) / 0.8)), transform: `translateY(${(1 - salida(cl((t + 0.1) / 0.8))) * 24}px)`, maxWidth: 780 }}>{p.sub}</div>}
            </div>
        </AbsoluteFill>
    );
};

const Cierre: React.FC<{ t: number; sigue?: string }> = ({ t }) => {
    if (t < 0) return null;
    const a = suave(cl(t / 0.8)), b = suave(cl((t - 0.12) / 0.8)), url = salida(cl((t - 1.35) / 0.8)), ag = salida(cl((t - 1.1) / 0.7));
    return (
        <AbsoluteFill>
            <AbsoluteFill style={{ background: CIAN, clipPath: `circle(${a * 1240}px at 960px 540px)` }} />
            <AbsoluteFill style={{ background: HERO, clipPath: `circle(${b * 1240}px at 960px 540px)` }}>
                <div style={{ position: 'absolute', inset: 0, display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center' }}>
                    <div style={{ marginLeft: 44 }}><Emblema alto={392} p={(t - 0.4) / 1.25} /></div>
                    <div style={{ marginTop: 52 }}><Palabra alto={116} color={TINTA} p={t > 0.75 ? suave(cl((t - 0.75) / 0.9)) : 0} /></div>
                    <div style={{ marginTop: 22, opacity: ag, transform: `translateY(${(1 - ag) * 14}px)` }}><Agency alto={42} color={TINTA} /></div>
                    <div style={{ marginTop: 60, background: TINTA, color: '#fff', fontFamily: ROTULOS, fontWeight: 600, fontSize: 32, letterSpacing: '0.05em', borderRadius: 80, padding: '20px 46px', opacity: url, transform: `translateY(${(1 - url) * 30}px)` }}>cuantica.agency</div>
                </div>
            </AbsoluteFill>
        </AbsoluteFill>
    );
};

export const Video: React.FC<Guion> = (g) => {
    const t = useCurrentFrame() / useVideoConfig().fps;
    const [espera] = useState(() => delayRender('fuentes'));
    useEffect(() => {
        Promise.all([['Roboto', 'roboto.woff2'], ['Montserrat', 'montserrat.woff2']].map(([n, f]) => new FontFace(n, `url(${staticFile(f)}) format('woff2')`, { weight: '100 900' }).load()))
            .then((xs) => { xs.forEach((x) => (document.fonts as any).add(x)); continueRender(espera); }).catch(() => continueRender(espera));
    }, [espera]);
    const enCierre = g.cierre ? t - g.cierre.t : -1, tapa = g.portada && t < g.portada.t1;
    return (
        <AbsoluteFill style={{ background: FONDO, overflow: 'hidden', WebkitFontSmoothing: 'antialiased' }}>
            <AbsoluteFill style={{ background: `radial-gradient(1300px 900px at ${78 + Math.sin(t * 0.25) * 5}% 95%, ${MORADO} 0%, rgba(68,47,145,0) 70%), linear-gradient(${TINTA}, ${FONDO})` }} />
            {!tapa && enCierre < 1 && g.mundos.filter((m) => t >= m.t0 && t < m.t1).map((m, i) => <Plano3D key={m.t0 + '-' + i} m={m} t={t} base={g.base} />)}
            {!tapa && enCierre < 1 && <Graficas lista={g.graficas} t={t} />}
            {/* La franja de arriba: la pantalla pasa por debajo del titular */}
            <div style={{ position: 'absolute', left: 0, right: 0, top: 0, height: 262, background: `linear-gradient(${TINTA} 0%, ${TINTA} 72%, rgba(41,21,114,0) 100%)` }} />
            <div style={{ position: 'absolute', left: 0, right: 0, bottom: 0, height: 90, background: 'linear-gradient(rgba(28,13,84,0), rgba(28,13,84,.7))' }} />
            <div style={{ position: 'absolute', right: 84, top: 60, display: 'flex', alignItems: 'center', gap: 20 }}>
                <Emblema alto={78} /><Palabra alto={35} color="#fff" />
            </div>
            <Pasos g={g} t={t} />
            {g.textos.map((x, i) => <Titular key={i} t={t} {...x} />)}
            {g.portada && <Portada p={g.portada} t={t} />}
            <Cierre t={enCierre} />
        </AbsoluteFill>
    );
};
