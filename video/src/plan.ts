// Convierte guion.json + tiempos de la voz + cajas de las capturas en una línea de tiempo en fotogramas.
import guion from '../guion.json';
import tiempos from '../public/voz/tiempos.json';
import cajasJson from '../public/capturas/cajas.json';

export const FPS = 30;
const CAPITULO = Math.round(2.4 * FPS);   // tarjeta de capítulo (sin voz)
const ANTES = Math.round(0.2 * FPS);      // silencio antes de la voz
const DESPUES = Math.round(0.55 * FPS);   // silencio después de la voz
export const FUNDIDO = 12;                // fotogramas de fundido entre pantallas distintas

export type Caja = [number, number, number, number];
type Palabra = {t: number; d: number; texto: string};
type Tiempo = {duracion: number; palabras: Palabra[]};
type Captura = {ancho: number; alto: number; ruta: string; cajas: Record<string, Caja>};
const T = tiempos as unknown as Record<string, Tiempo>;
export const CAPTURAS = cajasJson as unknown as Record<string, Captura>;

type FocoGuion = {caja: string; en?: string; zoom?: number};
type VistaGuion =
    | {tipo: 'portada'}
    | {tipo: 'perfiles'; activo: number}
    | {tipo: 'cierre'; fase: number}
    | {tipo: 'captura'; img: string; focos?: FocoGuion[]; dialogo?: {texto: string; en: string}};

export type Foco = {frame: number; caja: Caja; zoom?: number};
export type Vista =
    | {tipo: 'portada'}
    | {tipo: 'perfiles'; activo: number}
    | {tipo: 'cierre'; fase: number}
    | {tipo: 'captura'; img: string; inicial: Foco | null; focos: Foco[]; dialogo: {texto: string; frame: number} | null};

export type Item =
    | {tipo: 'capitulo'; inicio: number; dur: number; solape: number; numero: number; titulo: string; perfil?: string}
    | {tipo: 'paso'; inicio: number; dur: number; solape: number; pid: string; audio: number; perfil?: string; vista: Vista; clave: string};

export type Subtitulo = {desde: number; hasta: number; texto: string};

const normal = (s: string) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9ñ]/g, '');

/** Fotograma (relativo al paso) en que se pronuncia la palabra, buscando desde la posición "desde". */
function momento(pid: string, palabra: string, desde: {i: number}): number {
    const ps = T[pid].palabras;
    const objetivo = normal(palabra);
    for (let i = desde.i; i < ps.length; i++) {
        if (normal(ps[i].texto).startsWith(objetivo)) {
            desde.i = i + 1;
            return ANTES + Math.round(ps[i].t * FPS);
        }
    }
    throw new Error(`${pid}: la palabra "${palabra}" no aparece en la narración (o está antes que el foco anterior)`);
}

/** Corta la narración en subtítulos de hasta ~2 líneas, con el tiempo de cada palabra. */
function subtitulos(pid: string, texto: string, inicioAudio: number): Subtitulo[] {
    const ps = T[pid].palabras;
    const tokens = texto.split(/\s+/).filter(Boolean);
    // Empareja cada palabra del texto con su palabra hablada. Si Edge-TTS las agrupó distinto, reparte por proporción.
    const conLetras = tokens.map((t) => normal(t) !== '');
    const cuantas = conLetras.filter(Boolean).length;
    const tiempoDe: number[] = [];
    let j = 0;
    tokens.forEach((_, i) => {
        const k = cuantas === ps.length ? Math.min(j, ps.length - 1) : Math.floor((j / Math.max(cuantas, 1)) * ps.length);
        tiempoDe.push(ps[k]?.t ?? 0);
        if (conLetras[i]) j++;
    });
    const grupos: {desde: number; tokens: string[]}[] = [];
    let actual: string[] = [];
    let desde = 0;
    tokens.forEach((tok, i) => {
        if (actual.length === 0) desde = i;
        actual.push(tok);
        const largo = actual.join(' ').length;
        const pausa = /[.,:;!?]$/.test(tok);
        if (i === tokens.length - 1 || largo > 62 || (pausa && largo > 30)) {
            grupos.push({desde, tokens: actual});
            actual = [];
        }
    });
    const fin = inicioAudio + Math.round(T[pid].duracion * FPS);
    return grupos.map((g, n) => ({
        desde: inicioAudio + Math.round(tiempoDe[g.desde] * FPS) - 3,
        hasta: n + 1 < grupos.length ? inicioAudio + Math.round(tiempoDe[grupos[n + 1].desde] * FPS) - 3 : fin + 6,
        texto: g.tokens.join(' '),
    }));
}

function construir() {
    const items: Item[] = [];
    const subs: Subtitulo[] = [];
    let cursor = 0;
    let capitulo = 0;
    let anterior: {clave: string; ultimo: Foco | null} | null = null;

    for (const escena of guion.escenas as any[]) {
        if (!escena.sinCapitulo) {
            capitulo++;
            const solape = items.length ? FUNDIDO : 0;
            items.push({tipo: 'capitulo', inicio: cursor - solape, dur: CAPITULO + solape, solape, numero: capitulo,
                titulo: escena.titulo, perfil: escena.perfil});
            cursor += CAPITULO;
            anterior = {clave: 'capitulo', ultimo: null};
        }
        (escena.pasos as any[]).forEach((paso, n) => {
            const pid = `${escena.id}-${n + 1}`;
            if (!T[pid]) throw new Error(`Falta el audio de ${pid}: ejecute python3 scripts/voz.py`);
            const dur = ANTES + Math.round(T[pid].duracion * FPS) + DESPUES;
            const vg = paso.vista as VistaGuion;
            const clave = vg.tipo === 'captura' ? `captura:${vg.img}` : vg.tipo;
            const continua = anterior?.clave === clave;
            const solape = items.length && !continua ? FUNDIDO : 0;

            let vista: Vista;
            if (vg.tipo === 'captura') {
                const cap = CAPTURAS[vg.img];
                if (!cap) throw new Error(`${pid}: no existe la captura "${vg.img}" (ejecute node scripts/capturas.mjs)`);
                const pos = {i: 0};
                const focos: Foco[] = (vg.focos ?? []).map((f) => {
                    const caja = cap.cajas[f.caja];
                    if (!caja) throw new Error(`${pid}: la captura "${vg.img}" no tiene la caja "${f.caja}"`);
                    return {frame: (f.en ? momento(pid, f.en, pos) : 0) + solape, caja, zoom: f.zoom};
                }).sort((a, b) => a.frame - b.frame);
                const dialogo = vg.dialogo ? {texto: vg.dialogo.texto, frame: momento(pid, vg.dialogo.en, {i: 0}) + solape} : null;
                const inicial = continua && anterior?.ultimo ? {...anterior.ultimo, frame: 0} : null;
                vista = {tipo: 'captura', img: vg.img, inicial, focos, dialogo};
                anterior = {clave, ultimo: focos.length ? focos[focos.length - 1] : inicial};
            } else {
                vista = vg;
                anterior = {clave, ultimo: null};
            }

            items.push({tipo: 'paso', inicio: cursor - solape, dur: dur + solape, solape, pid, audio: solape + ANTES,
                perfil: paso.perfil ?? escena.perfil, vista, clave});
            subs.push(...subtitulos(pid, paso.texto, cursor + ANTES));
            cursor += dur;
        });
    }
    return {items, subs, total: cursor + Math.round(0.8 * FPS)};
}

export const PLAN = construir();
