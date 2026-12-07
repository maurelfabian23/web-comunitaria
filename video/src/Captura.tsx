// Captura del sitio dentro de una ventana de navegador, con cámara (zoom y desplazamiento),
// resaltado del elemento que menciona la voz, puntero y el cuadro de confirmación simulado.
import React from 'react';
import {AbsoluteFill, Img, interpolate, spring, staticFile, useCurrentFrame, useVideoConfig} from 'remotion';
import {C, COLOR_PERFIL, FUENTE, K, PAGINA, VENTANA} from './estilo';
import {CAPTURAS, Caja, Foco, Vista} from './plan';

type Cam = {cx: number; cy: number; s: number};
const ALTO_VISTA = VENTANA.alto / K;   // 720 px CSS visibles

const lerp = (a: number, b: number, p: number) => a + (b - a) * p;
const lerpCam = (a: Cam, b: Cam, p: number): Cam => ({cx: lerp(a.cx, b.cx, p), cy: lerp(a.cy, b.cy, p), s: lerp(a.s, b.s, p)});
const lerpCaja = (a: Caja, b: Caja, p: number): Caja => a.map((v, i) => lerp(v, b[i], p)) as Caja;

/** Encuadre de la cámara para que el elemento se vea grande y completo, sin salirse de la página. */
function encuadre(f: Foco, altoPagina: number): Cam {
    const [x, y, w, h] = f.caja;
    const s = f.zoom ?? Math.max(1, Math.min(1.6, (0.8 * PAGINA) / w, (0.72 * ALTO_VISTA) / h));
    const medioAncho = PAGINA / 2 / s;
    const medioAlto = ALTO_VISTA / 2 / s;
    let cx = x + w / 2;
    let cy = h * s > 0.85 * ALTO_VISTA ? y - 28 + medioAlto : y + h / 2;
    cx = Math.min(Math.max(cx, medioAncho), PAGINA - medioAncho);
    cy = Math.min(Math.max(cy, medioAlto), Math.max(medioAlto, altoPagina - medioAlto));
    return {cx, cy, s};
}

const esBoton = (f: Foco | null) => !!f && (f.zoom ?? 0) >= 1.5;

export const Captura: React.FC<{vista: Extract<Vista, {tipo: 'captura'}>; perfil?: string; dur: number}> = ({vista, perfil, dur}) => {
    const frame = useCurrentFrame();
    const {fps} = useVideoConfig();
    const cap = CAPTURAS[vista.img];

    // Estado inicial: el foco con que terminó el paso anterior (misma pantalla) o la parte superior de la página
    const general: Cam = {cx: PAGINA / 2, cy: ALTO_VISTA / 2, s: 1};
    let cam = vista.inicial ? encuadre(vista.inicial, cap.alto) : general;
    let caja: Caja | null = vista.inicial?.caja ?? null;
    let luz = vista.inicial ? 1 : 0;
    let puntero = esBoton(vista.inicial) ? 1 : 0;
    let clic = -1;

    if (!vista.inicial && vista.focos.length === 0) {
        cam = {...general, s: interpolate(frame, [0, dur], [1, 1.05])};   // leve acercamiento si no hay nada que resaltar
        cam.cy = ALTO_VISTA / 2 / cam.s;
    }
    for (const f of vista.focos) {
        if (frame < f.frame) break;
        const p = spring({frame: frame - f.frame, fps, config: {damping: 200}, durationInFrames: 24});
        cam = lerpCam(cam, encuadre(f, cap.alto), p);
        caja = caja ? lerpCaja(caja, f.caja, p) : f.caja;
        luz = lerp(luz, 1, p);
        puntero = lerp(puntero, esBoton(f) ? 1 : 0, p);
        if (esBoton(f)) clic = f.frame + 22;
    }

    const izq = VENTANA.ancho / 2 - cam.cx * K * cam.s;
    const arriba = VENTANA.alto / 2 - cam.cy * K * cam.s;
    const margen = 8;
    const color = COLOR_PERFIL[perfil ?? ''] ?? C.gris;

    // Puntero sobre el centro del elemento, en coordenadas de la ventana
    const px = caja ? izq + (caja[0] + caja[2] / 2) * K * cam.s : 0;
    const py = caja ? arriba + (caja[1] + caja[3] / 2) * K * cam.s : 0;
    const onda = clic >= 0 && frame >= clic ? interpolate(frame - clic, [0, 18], [0, 1], {extrapolateRight: 'clamp'}) : 0;

    return (
        <AbsoluteFill>
            <div style={{
                position: 'absolute', left: VENTANA.x, top: VENTANA.y, width: VENTANA.ancho, height: VENTANA.barra + VENTANA.alto,
                borderRadius: 16, overflow: 'hidden', background: C.fondo, boxShadow: '0 30px 70px rgba(0,0,0,.35)',
            }}>
                {/* Barra del navegador */}
                <div style={{height: VENTANA.barra, background: '#e6eaf0', display: 'flex', alignItems: 'center', padding: '0 18px', gap: 14,
                    fontFamily: FUENTE, borderBottom: '1px solid #cfd6e0'}}>
                    {['#ff5f57', '#febc2e', '#28c840'].map((c) => <div key={c} style={{width: 13, height: 13, borderRadius: 7, background: c}} />)}
                    <div style={{marginLeft: 14, flex: 1, height: 32, borderRadius: 16, background: C.blanco, display: 'flex', alignItems: 'center',
                        padding: '0 16px', fontSize: 18, color: C.gris, gap: 10}}>
                        <svg width="14" height="16" viewBox="0 0 14 16"><rect x="1" y="7" width="12" height="8" rx="2" fill={C.gris} /><path d="M4 7V5a3 3 0 016 0v2" stroke={C.gris} strokeWidth="2" fill="none" /></svg>
                        <span>index.php?r=<b style={{color: C.texto, fontWeight: 600}}>{cap.ruta}</b></span>
                    </div>
                    {perfil && (
                        <div style={{display: 'flex', alignItems: 'center', gap: 10, fontSize: 18, color: C.gris}}>
                            Viendo como
                            <span style={{background: color, color: C.blanco, fontWeight: 700, padding: '5px 14px', borderRadius: 14}}>{perfil}</span>
                        </div>
                    )}
                </div>

                {/* Página con cámara */}
                <div style={{position: 'relative', width: VENTANA.ancho, height: VENTANA.alto, overflow: 'hidden'}}>
                    <div style={{position: 'absolute', left: 0, top: 0, transformOrigin: '0 0',
                        transform: `translate(${izq}px, ${arriba}px) scale(${cam.s})`, width: VENTANA.ancho}}>
                        <Img src={staticFile(`capturas/${vista.img}.png`)} style={{width: VENTANA.ancho, display: 'block'}} />
                        {caja && (
                            <div style={{
                                position: 'absolute', left: caja[0] * K - margen, top: caja[1] * K - margen,
                                width: caja[2] * K + margen * 2, height: caja[3] * K + margen * 2, borderRadius: 14,
                                border: `${5 / cam.s}px solid ${C.coral}`, opacity: luz,
                                boxShadow: `0 0 0 6000px rgba(12, 22, 44, ${0.42 * luz}), 0 0 ${24 / cam.s}px rgba(224,122,95,.8)`,
                            }} />
                        )}
                    </div>

                    {/* Puntero y clic */}
                    {caja && puntero > 0.02 && (
                        <>
                            {onda > 0 && onda < 1 && (
                                <div style={{position: 'absolute', left: px - 40 * onda, top: py - 40 * onda, width: 80 * onda, height: 80 * onda,
                                    borderRadius: '50%', border: `4px solid ${C.coral}`, opacity: 1 - onda}} />
                            )}
                            <svg width="44" height="52" viewBox="0 0 22 26" style={{position: 'absolute', left: px - 6, top: py - 4, opacity: puntero,
                                filter: 'drop-shadow(0 3px 4px rgba(0,0,0,.4))', transform: `scale(${onda > 0 && onda < 0.4 ? 0.9 : 1})`}}>
                                <path d="M2 2 L2 21 L7 16.5 L10.5 24 L14 22.5 L10.5 15 L17.5 15 Z" fill={C.blanco} stroke={C.texto} strokeWidth="1.6" strokeLinejoin="round" />
                            </svg>
                        </>
                    )}

                    {vista.dialogo && <Dialogo texto={vista.dialogo.texto} desde={vista.dialogo.frame} />}
                </div>
            </div>
        </AbsoluteFill>
    );
};

/** Cuadro de confirmación del navegador (window.confirm), que no aparece en las capturas. */
const Dialogo: React.FC<{texto: string; desde: number}> = ({texto, desde}) => {
    const frame = useCurrentFrame();
    const {fps} = useVideoConfig();
    if (frame < desde) return null;
    const p = spring({frame: frame - desde, fps, config: {damping: 18, stiffness: 160}});
    return (
        <AbsoluteFill style={{background: `rgba(0,0,0,${0.35 * Math.min(p, 1)})`, alignItems: 'center', fontFamily: FUENTE}}>
            <div style={{marginTop: 40, width: 640, background: C.blanco, borderRadius: 14, padding: '30px 34px 26px',
                boxShadow: '0 20px 50px rgba(0,0,0,.35)', transform: `translateY(${(1 - p) * -30}px) scale(${0.9 + 0.1 * p})`, opacity: Math.min(p * 1.5, 1)}}>
                <div style={{fontSize: 24, fontWeight: 700, color: C.texto, marginBottom: 14}}>Este sitio dice</div>
                <div style={{fontSize: 24, color: C.texto, lineHeight: 1.45}}>{texto}</div>
                <div style={{display: 'flex', justifyContent: 'flex-end', gap: 14, marginTop: 26}}>
                    <div style={{padding: '10px 26px', borderRadius: 22, background: C.azul, color: C.blanco, fontSize: 21, fontWeight: 600}}>Aceptar</div>
                    <div style={{padding: '10px 26px', borderRadius: 22, border: `2px solid ${C.azul}`, color: C.azul, fontSize: 21, fontWeight: 600}}>Cancelar</div>
                </div>
            </div>
        </AbsoluteFill>
    );
};
