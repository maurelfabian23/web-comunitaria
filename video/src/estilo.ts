// Paleta del sitio (assets/css/main.css) y medidas comunes del video (1920 × 1080).
export const C = {
    azul: '#1B3B6F',
    azulOscuro: '#14294f',
    azulMedio: '#3d6cb5',
    azul50: '#eef2f9',
    verde: '#2D6A4F',
    verde50: '#e7f3ed',
    coral: '#E07A5F',
    coral50: '#fdf0ec',
    fondo: '#F8F9FA',
    texto: '#212529',
    gris: '#5a636b',
    blanco: '#fff',
};

export const FUENTE = 'system-ui, "DejaVu Sans", "Segoe UI", Roboto, Arial, sans-serif';

// Ventana del navegador donde se muestran las capturas (la página se ve a 1280 px de ancho, escala 1,2).
export const VENTANA = {x: 192, y: 22, ancho: 1536, barra: 48, alto: 864};
export const PAGINA = 1280;          // ancho de la página capturada, en px CSS
export const K = VENTANA.ancho / PAGINA;
export const SUB_Y = VENTANA.y + VENTANA.barra + VENTANA.alto;   // inicio de la franja de subtítulos

export const COLOR_PERFIL: Record<string, string> = {
    'Visitante': C.gris,
    'Consultor': C.azulMedio,
    'Vocero comunal': C.verde,
    'Administrador': C.coral,
};
