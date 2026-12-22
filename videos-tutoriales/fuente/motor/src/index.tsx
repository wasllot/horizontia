import React from 'react';
import { Composition, registerRoot } from 'remotion';
import { Video, type Guion } from './Video';

const vacio: Guion = { id: 'vacio', fps: 60, frames: 60, base: '', textos: [], mundos: [], cierre: null };

const Raiz: React.FC = () => (
    <Composition
        id="Pantalla"
        component={Video as unknown as React.ComponentType<Record<string, unknown>>}
        width={1920}
        height={1080}
        fps={60}
        durationInFrames={60}
        defaultProps={vacio as unknown as Record<string, unknown>}
        calculateMetadata={({ props }) => ({ durationInFrames: (props as unknown as Guion).frames, fps: (props as unknown as Guion).fps })}
    />
);

registerRoot(Raiz);
