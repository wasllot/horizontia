// La marca de cuantica.agency, medida en su propio sitio: colores, fuentes y logo oficial.
import React from 'react';
import { Easing, Img, staticFile } from 'remotion';

export const W = 1920, H = 1080, CX = 960, CY = 640;           // el centro del escenario: debajo de la franja del titular
export const TINTA = '#291572', FONDO = '#1c0d54', MORADO = '#442f91', LILA = '#5d4bb7', CIAN = '#0de5fc', AZUL = '#366ef5', VERDE = '#00ff00', VERDE2 = '#22bf25';
export const TITULOS = 'Roboto', ROTULOS = 'Montserrat';
export const HERO = 'linear-gradient(118deg, #5b95fb 0%, #7d8dfc 42%, #a487fb 74%, #8d62df 100%)';   // el degradado de la portada del sitio

const cl = (v: number) => Math.min(1, Math.max(0, v));
const salida = Easing.bezier(0.16, 1, 0.3, 1);

const PALABRA = 'M33.01 6.99A18.4 18.4 0 1 0 33.01 33.01M49 0V23.4A15 15 0 0 0 79 23.4V0M90 40L107 0L124 40M96.5 26H117.5M106 -5.5L112 -12.5M136 40V0L166 40V0M177 1.6H207M192 1.6V40M220 0V40M266.01 6.99A18.4 18.4 0 1 0 266.01 33.01M276 40L293 0L310 40M282.5 26H303.5';
const AGENCY = 'M0 20L8.5 0L17 20M3.3 13H13.7M56.5 3.6A9.7 9.7 0 1 0 57.6 15.2V10.6H50M95 0H83.5V20H95M83.5 9.8H93.5M122 20V0L137 20V0M180 3.4A9.7 9.7 0 1 0 180 16.6M205 0L212.5 11L220 0M212.5 11V20';

/** «CUÁNTICA» con los trazos del logo; `p` lo va dibujando. */
export const Palabra: React.FC<{ alto: number; color: string; p?: number }> = ({ alto, color, p = 1 }) => (
    <svg viewBox="-4 -16 318 60" height={alto} style={{ display: 'block', overflow: 'visible' }}>
        <path d={PALABRA} fill="none" stroke={color} strokeWidth={3} strokeLinecap="round" strokeLinejoin="round" pathLength={1} strokeDasharray={p >= 1 ? undefined : `${0.12 * p} ${0.12 * (1 - p) + 0.0001}`} opacity={cl(p * 3)} />
    </svg>
);
export const Agency: React.FC<{ alto: number; color: string }> = ({ alto, color }) => (
    <svg viewBox="-3 -3 226 26" height={alto} style={{ display: 'block', overflow: 'visible' }}><path d={AGENCY} fill="none" stroke={color} strokeWidth={2.4} strokeLinecap="round" strokeLinejoin="round" /></svg>
);

/** El emblema oficial (954 × 1104). `p` lo descubre girando desde la punta de abajo, como si se trazara la C. */
export const Emblema: React.FC<{ alto: number; p?: number }> = ({ alto, p = 1 }) => {
    const e = salida(cl(p)), g = 360 * e;
    return <Img src={staticFile('emblema.png')} style={{ height: alto, width: alto * 954 / 1104, display: 'block', maxWidth: 'none', WebkitMaskImage: e >= 0.999 ? undefined : `conic-gradient(from 90deg at 58% 50%, #000 ${g}deg, transparent ${g + 0.5}deg)` }} />;
};
