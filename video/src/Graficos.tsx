// Pantallas dibujadas (sin capturas): portada, tarjeta de capítulo, perfiles, cierre, fondo y subtítulos.
import React from 'react';
import {AbsoluteFill, Img, interpolate, spring, staticFile, useCurrentFrame, useVideoConfig} from 'remotion';
import {C, COLOR_PERFIL, FUENTE, SUB_Y} from './estilo';
import {PLAN} from './plan';

const useEntrada = (retraso = 0, config = {damping: 16, stiffness: 120}) => {
    const frame = useCurrentFrame();
    const {fps} = useVideoConfig();
    return spring({frame: frame - retraso, fps, config});
};

export const Icono: React.FC<{nombre: string; tam?: number; color?: string}> = ({nombre, tam = 40, color = C.azul}) => (
    <svg width={tam} height={tam} style={{fill: 'none', stroke: color, strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round'}}>
        <use href={`${staticFile('marca/iconos.svg')}#${nombre}`} />
    </svg>
);

export const Fondo: React.FC = () => (
    <AbsoluteFill style={{background: `radial-gradient(ellipse at 30% 20%, ${C.azul} 0%, ${C.azulOscuro} 70%)`}} />
);

export const Portada: React.FC = () => {
    const a = useEntrada(0);
    const b = useEntrada(10);
    const c = useEntrada(20);
    return (
        <AbsoluteFill style={{alignItems: 'center', justifyContent: 'center', fontFamily: FUENTE, color: C.blanco, paddingBottom: 120}}>
            <Img src={staticFile('marca/logo.svg')} style={{width: 230, height: 230, transform: `scale(${a})`,
                filter: 'drop-shadow(0 14px 30px rgba(0,0,0,.35))'}} />
            <div style={{marginTop: 44, fontSize: 30, letterSpacing: 6, textTransform: 'uppercase', color: C.coral, fontWeight: 700,
                opacity: b, transform: `translateY(${(1 - b) * 20}px)`}}>Tutorial</div>
            <div style={{marginTop: 14, fontSize: 82, fontWeight: 800, textAlign: 'center', lineHeight: 1.1,
                opacity: b, transform: `translateY(${(1 - b) * 30}px)`}}>Cómo usar el sitio web comunitario</div>
            <div style={{marginTop: 26, fontSize: 36, color: '#c9d6ec', opacity: c, transform: `translateY(${(1 - c) * 20}px)`}}>
                Urbanización José Antonio Anzoátegui · Barcelona, Estado Anzoátegui
            </div>
        </AbsoluteFill>
    );
};

export const Capitulo: React.FC<{numero: number; titulo: string; perfil?: string}> = ({numero, titulo, perfil}) => {
    const a = useEntrada(4);
    const b = useEntrada(12);
    const linea = useEntrada(8, {damping: 200, stiffness: 100});
    return (
        <AbsoluteFill style={{alignItems: 'center', justifyContent: 'center', fontFamily: FUENTE, color: C.blanco, paddingBottom: 100}}>
            <div style={{fontSize: 34, letterSpacing: 8, textTransform: 'uppercase', color: C.coral, fontWeight: 700,
                opacity: a, transform: `translateY(${(1 - a) * 20}px)`}}>Parte {numero}</div>
            <div style={{fontSize: 104, fontWeight: 800, marginTop: 10, opacity: a, transform: `translateY(${(1 - a) * 40}px)`}}>{titulo}</div>
            <div style={{width: 160 * linea, height: 8, borderRadius: 4, background: C.coral, marginTop: 26}} />
            {perfil && (
                <div style={{marginTop: 40, fontSize: 32, opacity: b, display: 'flex', alignItems: 'center', gap: 14, color: '#c9d6ec'}}>
                    Perfil:
                    <span style={{background: COLOR_PERFIL[perfil], color: C.blanco, fontWeight: 700, padding: '8px 22px', borderRadius: 24}}>{perfil}</span>
                </div>
            )}
        </AbsoluteFill>
    );
};

const PERFILES = [
    {nombre: 'Visitante', icono: 'ver', lema: 'Sin cuenta', puede: ['Historia, comunidad y noticias', 'Estadísticas del censo', 'Documentos públicos y galería']},
    {nombre: 'Consultor', icono: 'usuario', lema: 'Vecino registrado', puede: ['Todo lo del visitante', 'Documentos reservados a vecinos']},
    {nombre: 'Vocero comunal', icono: 'megafono', lema: 'Lo asigna el administrador', puede: ['Publica y actualiza contenido', 'Censo de familias y personas', 'Sube documentos y fotos']},
    {nombre: 'Administrador', icono: 'candado', lema: 'Gestiona el sistema', puede: ['Todo lo del vocero', 'Usuarios y perfiles', 'Respaldos y bitácora']},
];

export const Perfiles: React.FC<{activo: number}> = ({activo}) => {
    const frame = useCurrentFrame();
    const {fps} = useVideoConfig();
    const cambio = spring({frame, fps, config: {damping: 200}, durationInFrames: 18});
    const previo = activo - 1;   // en el paso anterior estaba resaltado el perfil anterior
    return (
        <AbsoluteFill style={{fontFamily: FUENTE, alignItems: 'center', paddingTop: 80}}>
            <div style={{fontSize: 64, fontWeight: 800, color: C.blanco}}>¿Quién puede hacer qué?</div>
            <div style={{display: 'flex', gap: 26, marginTop: 60, alignItems: 'stretch'}}>
                {PERFILES.map((p, i) => {
                    const entra = activo === -1 ? spring({frame: frame - 8 - i * 8, fps, config: {damping: 15, stiffness: 110}}) : 1;
                    const nivel = (k: number) => (k === -1 ? 1 : i === k ? 1 : 0.42);
                    const realce = (k: number) => (k >= 0 && i === k ? 1 : 0);
                    const op = activo === -1 ? 1 : previo === -1 && activo === 0 ? interpolate(cambio, [0, 1], [1, nivel(activo)]) : interpolate(cambio, [0, 1], [nivel(previo), nivel(activo)]);
                    const r = interpolate(cambio, [0, 1], [realce(previo), realce(activo)]);
                    const color = COLOR_PERFIL[p.nombre];
                    return (
                        <React.Fragment key={p.nombre}>
                            {i > 0 && <div style={{alignSelf: 'center', fontSize: 54, color: '#8ea4cc', fontWeight: 300, opacity: entra}}>+</div>}
                            <div style={{
                                width: 352, background: C.blanco, borderRadius: 22, padding: '34px 30px', opacity: entra * op,
                                transform: `translateY(${(1 - entra) * 60 - r * 18}px) scale(${1 + r * 0.05})`,
                                boxShadow: r > 0.01 ? `0 0 0 ${6 * r}px ${color}, 0 24px 50px rgba(0,0,0,.35)` : '0 14px 30px rgba(0,0,0,.25)',
                            }}>
                                <div style={{width: 86, height: 86, borderRadius: 43, background: color, display: 'flex', alignItems: 'center', justifyContent: 'center'}}>
                                    <Icono nombre={p.icono} tam={46} color={C.blanco} />
                                </div>
                                <div style={{fontSize: 38, fontWeight: 800, color: C.azul, marginTop: 22}}>{p.nombre}</div>
                                <div style={{fontSize: 24, color: C.gris, marginTop: 6}}>{p.lema}</div>
                                <div style={{height: 2, background: '#e3e8ef', margin: '22px 0'}} />
                                {p.puede.map((t) => (
                                    <div key={t} style={{display: 'flex', gap: 12, fontSize: 25, color: C.texto, lineHeight: 1.3, marginBottom: 14}}>
                                        <Icono nombre="ok" tam={28} color={C.verde} />
                                        <span style={{flex: 1}}>{t}</span>
                                    </div>
                                ))}
                            </div>
                        </React.Fragment>
                    );
                })}
            </div>
        </AbsoluteFill>
    );
};

const PASOS_CIERRE = [
    {icono: 'usuario', texto: 'Crea tu cuenta con el botón Registrarme'},
    {icono: 'buscar', texto: 'Explora el sitio y su información'},
    {icono: 'megafono', texto: '¿Vas a ser vocero? Pide al administrador que cambie tu perfil'},
];

export const Cierre: React.FC<{fase: number}> = ({fase}) => {
    const frame = useCurrentFrame();
    const {fps} = useVideoConfig();
    const visibles = fase === 0 ? 2 : 3;
    const gracias = fase === 2 ? spring({frame: frame - 4, fps, config: {damping: 15, stiffness: 100}}) : 0;
    const logo = fase === 0 ? spring({frame, fps, config: {damping: 15}}) : 1;
    return (
        <AbsoluteFill style={{fontFamily: FUENTE, alignItems: 'center', paddingTop: 90, color: C.blanco}}>
            <div style={{display: 'flex', alignItems: 'center', gap: 34, opacity: 1 - gracias * 0.0}}>
                <Img src={staticFile('marca/logo.svg')} style={{width: 140, height: 140, transform: `scale(${logo})`}} />
                <div style={{fontSize: 76, fontWeight: 800}}>Para empezar</div>
            </div>
            <div style={{marginTop: 54, display: 'flex', flexDirection: 'column', gap: 22, opacity: 1 - gracias * 0.75}}>
                {PASOS_CIERRE.slice(0, visibles).map((p, i) => {
                    const nuevo = (fase === 0 && i < 2) || (fase === 1 && i === 2);
                    const e = nuevo ? spring({frame: frame - 10 - (fase === 0 ? i * 30 : 0), fps, config: {damping: 16}}) : 1;
                    return (
                        <div key={p.texto} style={{display: 'flex', alignItems: 'center', gap: 26, background: 'rgba(255,255,255,.1)', borderRadius: 20,
                            padding: '22px 36px', width: 1180, opacity: e, transform: `translateX(${(1 - e) * -80}px)`}}>
                            <div style={{width: 64, height: 64, borderRadius: 32, background: C.coral, display: 'flex', alignItems: 'center', justifyContent: 'center',
                                fontSize: 34, fontWeight: 800}}>{i + 1}</div>
                            <Icono nombre={p.icono} tam={44} color={C.blanco} />
                            <div style={{fontSize: 40, fontWeight: 600}}>{p.texto}</div>
                        </div>
                    );
                })}
            </div>
            {fase === 2 && (
                <AbsoluteFill style={{alignItems: 'center', justifyContent: 'center', paddingBottom: 60}}>
                    <div style={{background: C.blanco, color: C.azul, borderRadius: 28, padding: '46px 70px', fontSize: 64, fontWeight: 800, textAlign: 'center',
                        maxWidth: 1400, lineHeight: 1.2, boxShadow: '0 30px 70px rgba(0,0,0,.4)', transform: `scale(${0.7 + 0.3 * gracias})`, opacity: gracias}}>
                        ¡Gracias por cuidar la memoria de tu comunidad!
                    </div>
                </AbsoluteFill>
            )}
        </AbsoluteFill>
    );
};

/** Subtítulos en la franja inferior (debajo de la ventana del navegador). */
export const Subtitulos: React.FC = () => {
    const frame = useCurrentFrame();
    const sub = PLAN.subs.find((s) => frame >= s.desde && frame < s.hasta);
    if (!sub) return null;
    const op = interpolate(frame, [sub.desde, sub.desde + 4, sub.hasta - 4, sub.hasta], [0, 1, 1, 0], {extrapolateLeft: 'clamp', extrapolateRight: 'clamp'});
    return (
        <div style={{position: 'absolute', left: 0, right: 0, top: SUB_Y, height: 1080 - SUB_Y, display: 'flex', alignItems: 'center',
            justifyContent: 'center', fontFamily: FUENTE}}>
            <div style={{maxWidth: 1560, textAlign: 'center', fontSize: 38, lineHeight: 1.3, color: C.blanco, fontWeight: 600, opacity: op,
                textShadow: '0 2px 8px rgba(0,0,0,.6)'}}>{sub.texto}</div>
        </div>
    );
};
