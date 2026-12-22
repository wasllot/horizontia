// Los gráficos que explican una idea entre dos pantallas (SVG animado sobre el mismo fondo). Escenario útil: x 84–1836, y 240–1050.
// Cada uno recibe `u`, los segundos desde que entró, y `paso(n)`, los segundos desde que se pidió su parte n (−1 si todavía no).
import React from 'react';
import { AbsoluteFill, Easing } from 'remotion';
import { CIAN, FONDO, LILA, ROTULOS, TINTA, TITULOS, VERDE } from './marca';

export type Grafica = { t0: number; t1: number; tipo: string; datos: any; pasos: { t: number; n: number }[] };

const BLANCO = '#fff', GRIS = 'rgba(255,255,255,.72)', PANEL = '#3a2688', BORDE = 'rgba(255,255,255,.16)', ROJO = '#ff7d8c';
const cl = (v: number, a = 0, b = 1) => Math.min(b, Math.max(a, v));
const mix = (a: number, b: number, p: number) => a + (b - a) * p;
const sale = Easing.bezier(0.16, 1, 0.3, 1), suave = Easing.bezier(0.62, 0.02, 0.14, 1);
const rebote = (p: number) => { const x = cl(p); return x >= 1 ? 1 : 1 - Math.pow(2, -9 * x) * Math.cos(x * 7.2); };
const en = (u: number, t: number, d = 0.8) => sale(cl((u - t) / d));

const T: React.FC<{ x: number; y: number; s?: number; w?: number; c?: string; a?: 'start' | 'middle' | 'end'; o?: number; f?: string; e?: string; children: React.ReactNode }> = ({ x, y, s = 40, w = 600, c = BLANCO, a = 'start', o = 1, f = TITULOS, e = '-0.015em', children }) => (
    <text x={x} y={y} fontFamily={f} fontSize={s} fontWeight={w} fill={c} textAnchor={a} opacity={o} letterSpacing={e}>{children}</text>
);
/** Entra creciendo desde su centro. */
const Salta: React.FC<{ p: number; x: number; y: number; children: React.ReactNode }> = ({ p, x, y, children }) => <g opacity={cl(p * 2.5)} transform={`translate(${x} ${y}) scale(${mix(0.72, 1, p)}) translate(${-x} ${-y})`}>{children}</g>;
const Palomita: React.FC<{ x: number; y: number; r: number; p: number; mal?: boolean }> = ({ x, y, r, p, mal }) => (
    <g transform={`translate(${x} ${y}) scale(${rebote(p)})`} opacity={cl(p * 4)}>
        <circle r={r} fill={mal ? ROJO : VERDE} />
        <path d={mal ? `M ${-r * 0.34} ${-r * 0.34} L ${r * 0.34} ${r * 0.34} M ${r * 0.34} ${-r * 0.34} L ${-r * 0.34} ${r * 0.34}` : `M ${-r * 0.42} ${r * 0.02} L ${-r * 0.1} ${r * 0.34} L ${r * 0.44} ${-r * 0.32}`} fill="none" stroke={TINTA} strokeWidth={r * 0.22} strokeLinecap="round" strokeLinejoin="round" />
    </g>
);
/** El archivo .zip: una hoja con su cremallera. */
const Zip: React.FC<{ x: number; y: number; k?: number; nombre?: string; nota?: string }> = ({ x, y, k = 1, nombre, nota }) => (
    <g transform={`translate(${x} ${y}) scale(${k})`}>
        <path d="M -92 -122 H 44 L 92 -74 V 106 A 18 18 0 0 1 74 124 H -74 A 18 18 0 0 1 -92 106 Z" fill={BLANCO} />
        <path d="M 44 -122 L 92 -74 H 60 A 16 16 0 0 1 44 -90 Z" fill="#cfc7f3" />
        {Array.from({ length: 7 }, (_, i) => <rect key={i} x={i % 2 ? -34 : -50} y={-108 + i * 17} width={16} height={11} rx={3} fill={LILA} />)}
        <rect x={-54} y={14} width={40} height={48} rx={9} fill={TINTA} /><rect x={-41} y={36} width={14} height={16} rx={4} fill={CIAN} />
        <T x={0} y={56} s={44} w={800} c={TINTA} f={ROTULOS}>ZIP</T>
        {nombre && <T x={0} y={176} s={34} w={600} a="middle">{nombre}</T>}
        {nota && <T x={0} y={216} s={27} w={500} c={GRIS} a="middle">{nota}</T>}
    </g>
);
const Carpeta: React.FC<{ x: number; y: number; s?: number; c?: string }> = ({ x, y, s = 1, c = '#ffcf4d' }) => <g transform={`translate(${x} ${y}) scale(${s})`}><path d="M -26 -18 A 6 6 0 0 1 -20 -24 H -7 L 0 -16 H 21 A 6 6 0 0 1 27 -10 V 16 A 6 6 0 0 1 21 22 H -20 A 6 6 0 0 1 -26 16 Z" fill={c} /></g>;
const Hoja: React.FC<{ x: number; y: number; c?: string }> = ({ x, y, c = '#cfc7f3' }) => <g transform={`translate(${x} ${y})`}><path d="M -17 -23 H 6 L 18 -11 V 18 A 5 5 0 0 1 13 23 H -12 A 5 5 0 0 1 -17 18 Z" fill={c} /><path d="M -8 0 H 9 M -8 9 H 4" stroke={TINTA} strokeWidth={3.4} strokeLinecap="round" /></g>;

// ── De tu herramienta a la plataforma ───────────────────────────────────────────────────────────
const Puente: React.FC<{ u: number; d: any; paso: (n: number) => number }> = ({ u, d, paso }) => {
    const v = paso(1), l = paso(2), viaje = v < 0 ? 0 : suave(cl(v / 1.15)), x = mix(960, 960, viaje);
    return (
        <>
            <T x={345} y={318} s={27} w={600} c={GRIS} a="middle" f={ROTULOS} e="0.12em" o={en(u, 0.1)}>TU HERRAMIENTA</T>
            {d.apps.map((n: string, i: number) => { const p = rebote((u - 0.2 - i * 0.14) / 0.9), y = 398 + i * 128; return <Salta key={n} p={p} x={345} y={y + 48}><rect x={150} y={y} width={390} height={96} rx={24} fill={PANEL} stroke={BORDE} strokeWidth={2} /><circle cx={202} cy={y + 48} r={11} fill={[CIAN, VERDE, '#ffcf4d', '#ff8fd8'][i % 4]} /><T x={236} y={y + 62} s={40} w={600}>{n}</T></Salta>; })}
            {v >= 0 && <>
                <path d="M 590 640 H 800" stroke={CIAN} strokeWidth={6} strokeLinecap="round" strokeDasharray="4 18" strokeDashoffset={-u * 40} opacity={en(v, 0)} />
                <g opacity={cl(v / 0.25)} transform={`translate(${mix(-420, 0, viaje)} 0)`}><Zip x={x} y={610} k={1.3} nombre="Un solo archivo" nota="exportado como SCORM 1.2" /></g>
            </>}
            {l >= 0 && <>
                <path d="M 1120 640 H 1300" stroke={CIAN} strokeWidth={6} strokeLinecap="round" strokeDasharray="4 18" strokeDashoffset={-u * 40} opacity={en(l, 0)} />
                <Salta p={rebote((l - 0.1) / 0.9)} x={1570} y={640}>
                    <T x={1570} y={318} s={27} w={600} c={GRIS} a="middle" f={ROTULOS} e="0.12em">TU CURSO</T>
                    <rect x={1330} y={398} width={480} height={330} rx={26} fill={BLANCO} /><rect x={1330} y={398} width={480} height={56} rx={26} fill="#14213d" /><rect x={1330} y={428} width={480} height={26} fill="#14213d" />
                    <rect x={1354} y={416} width={86} height={22} rx={11} fill="#fed304" />
                    <circle cx={1500} cy={590} r={62} fill="#ffc53d" /><circle cx={1640} cy={560} r={26} fill="#3f8fe0" /><circle cx={1712} cy={640} r={36} fill="#d8b06a" /><circle cx={1500} cy={590} r={112} fill="none" stroke="#dfe3f2" strokeWidth={3} />
                </Salta>
                {d.guarda.map((s: string, i: number) => { const p = l - 0.75 - i * 0.35; return <g key={s} opacity={cl(p * 3)}><Palomita x={1360} y={790 + i * 72} r={22} p={p / 0.7} /><T x={1400} y={803 + i * 72} s={36} w={600}>{s}</T></g>; })}
            </>}
        </>
    );
};

// ── Qué lleva dentro el .zip, y el error de la carpeta de más ───────────────────────────────────
const Lista: React.FC<{ x: number; y: number; w: number; titulo: string; filas: any[]; u: number; marca?: number }> = ({ x, y, w, titulo, filas, u, marca = -1 }) => (
    <g>
        <rect x={x} y={y} width={w} height={118 + filas.length * 84} rx={28} fill={PANEL} stroke={BORDE} strokeWidth={2} />
        <rect x={x + 32} y={y + 30} width={34} height={40} rx={7} fill={BLANCO} /><rect x={x + 42} y={y + 44} width={13} height={16} rx={4} fill={LILA} />
        <T x={x + 86} y={y + 61} s={33} w={600}>{titulo}</T><line x1={x} x2={x + w} y1={y + 94} y2={y + 94} stroke={BORDE} strokeWidth={2} />
        {filas.map((f, i) => {
            const p = en(u, 0.25 + i * 0.13, 0.7), yy = y + 108 + i * 84, on = f.clave && marca >= 0, sang = (f.nivel || 0) * 58;
            return (
                <g key={i} opacity={cl(p * 1.6)} transform={`translate(${(1 - p) * 90} 0)`}>
                    {on && <rect x={x + 14} y={yy} width={w - 28} height={74} rx={18} fill={f.mal ? 'rgba(255,125,140,.16)' : 'rgba(13,229,252,.14)'} stroke={f.mal ? ROJO : CIAN} strokeWidth={3.5} opacity={cl(marca / 0.3)} />}
                    {f.carpeta ? <Carpeta x={x + 62 + sang} y={yy + 38} /> : <Hoja x={x + 60 + sang} y={yy + 37} c={f.clave ? BLANCO : undefined} />}
                    <T x={x + 106 + sang} y={yy + 50} s={35} w={f.clave ? 700 : 500} c={f.clave ? BLANCO : GRIS}>{f.n}</T>
                </g>
            );
        })}
    </g>
);
const Dentro: React.FC<{ u: number; d: any; paso: (n: number) => number }> = ({ u, d, paso }) => {
    const m = paso(1);
    return (
        <>
            <Salta p={rebote(u / 0.9)} x={430} y={600}><Zip x={430} y={590} k={1.75} nombre={d.zip} /></Salta>
            <path d="M 660 620 H 800" stroke={CIAN} strokeWidth={6} strokeLinecap="round" strokeDasharray="4 18" strokeDashoffset={-u * 40} opacity={en(u, 0.4)} />
            <Lista x={860} y={330} w={820} titulo={d.titulo} filas={d.filas} u={u - 0.3} marca={m} />
            {m >= 0 && <g opacity={cl((m - 0.25) * 3)}><T x={860} y={985} s={36} w={500} c={BLANCO}>{d.nota}</T></g>}
        </>
    );
};
const Comparar: React.FC<{ u: number; d: any; paso: (n: number) => number }> = ({ u, d, paso }) => {
    const b = paso(1);
    return (
        <>
            {b >= 0 && <><Lista x={990} y={420} w={760} titulo={d.bien.titulo} filas={d.bien.filas} u={b} marca={b - 0.6} /><Palomita x={1750} y={420} r={40} p={(b - 0.7) / 0.7} /><T x={990} y={380} s={38} w={700} o={en(b, 0.1)}>{d.bien.rotulo}</T></>}
            <g transform={`translate(${mix(410, 0, b < 0 ? 0 : suave(cl(b / 0.8)))} 0)`}><T x={170} y={380} s={38} w={700} o={en(u, 0.1)}>{d.mal.rotulo}</T><Lista x={170} y={420} w={760} titulo={d.mal.titulo} filas={d.mal.filas} u={u} marca={u - 1.1} /><Palomita x={930} y={420} r={40} p={(u - 1.2) / 0.7} mal /></g>
        </>
    );
};

// ── Lista de comprobación ───────────────────────────────────────────────────────────────────────
const Repaso: React.FC<{ u: number; d: any; paso: (n: number) => number }> = ({ d, paso, u }) => {
    const n = d.puntos.length, alto = Math.min(152, 760 / n), y0 = 640 - ((n - 1) * alto) / 2;
    return (
        <>{d.puntos.map((s: string[], i: number) => { const q = i === 0 ? u : paso(i), p = q < 0 ? 0 : en(q, 0, 0.8), y = y0 + i * alto; return q < 0 ? null : (
            <g key={i} opacity={cl(p * 1.6)} transform={`translate(${(1 - p) * 220} 0)`}><rect x={330} y={y - alto * 0.41} width={1260} height={alto * 0.82} rx={30} fill={PANEL} stroke={BORDE} strokeWidth={2} /><Palomita x={410} y={y} r={30} p={(q - 0.25) / 0.7} /><T x={476} y={y + (s[1] ? -4 : 15)} s={42} w={700}>{s[0]}</T>{s[1] && <T x={476} y={y + 38} s={29} w={500} c={GRIS}>{s[1]}</T>}</g>
        ); })}</>
    );
};

const TIPOS: Record<string, React.FC<any>> = { puente: Puente, dentro: Dentro, comparar: Comparar, repaso: Repaso };
export const Graficas: React.FC<{ lista?: Grafica[]; t: number }> = ({ lista = [], t }) => (
    <>
        {lista.filter((g) => t >= g.t0 && t < g.t1).map((g, i) => {
            const C = TIPOS[g.tipo], z = suave(cl((t - (g.t1 - 0.4)) / 0.4));
            const paso = (n: number) => { const p = g.pasos.find((x) => x.n === n); return p && t >= p.t ? t - p.t : -1; };
            return <AbsoluteFill key={g.t0 + '-' + i} style={{ opacity: 1 - z, transform: `translateX(${-z * 240}px)` }}><svg width={1920} height={1080} viewBox="0 0 1920 1080"><C u={t - g.t0} d={g.datos} paso={paso} /></svg></AbsoluteFill>;
        })}
    </>
);
void FONDO;
