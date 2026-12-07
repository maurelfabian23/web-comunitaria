import React from 'react';
import {AbsoluteFill, Audio, interpolate, Sequence, staticFile, useCurrentFrame} from 'remotion';
import {Captura} from './Captura';
import {Capitulo, Cierre, Fondo, Perfiles, Portada, Subtitulos} from './Graficos';
import {Item, PLAN} from './plan';

/** Fundido de entrada cuando la pantalla cambia (los pasos sobre la misma captura continúan sin corte). */
const Fundido: React.FC<{solape: number; children: React.ReactNode}> = ({solape, children}) => {
    const frame = useCurrentFrame();
    const op = solape > 0 ? interpolate(frame, [0, solape], [0, 1], {extrapolateRight: 'clamp'}) : 1;
    return <AbsoluteFill style={{opacity: op}}>{children}</AbsoluteFill>;
};

const Contenido: React.FC<{item: Item}> = ({item}) => {
    if (item.tipo === 'capitulo') return <Capitulo numero={item.numero} titulo={item.titulo} perfil={item.perfil} />;
    const v = item.vista;
    switch (v.tipo) {
        case 'portada': return <Portada />;
        case 'perfiles': return <Perfiles activo={v.activo} />;
        case 'cierre': return <Cierre fase={v.fase} />;
        case 'captura': return <Captura vista={v} perfil={item.perfil} dur={item.dur} />;
    }
};

export const Tutorial: React.FC = () => (
    <AbsoluteFill>
        <Fondo />
        {PLAN.items.map((item, i) => (
            <Sequence key={i} from={item.inicio} durationInFrames={item.dur} name={item.tipo === 'paso' ? item.pid : `Parte ${item.numero}`}>
                <Fundido solape={item.solape}>
                    <Fondo />
                    <Contenido item={item} />
                </Fundido>
                {item.tipo === 'paso' && (
                    <Sequence from={item.audio} layout="none">
                        <Audio src={staticFile(`voz/${item.pid}.mp3`)} />
                    </Sequence>
                )}
            </Sequence>
        ))}
        <Subtitulos />
    </AbsoluteFill>
);
