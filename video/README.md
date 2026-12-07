# Video tutorial del sitio

Video explicativo (≈5 min, 1920×1080) hecho con [Remotion](https://www.remotion.dev/) y narración de Edge-TTS (voz `es-VE-PaolaNeural`).
Resultado: `salida/tutorial.mp4` (no se sube al repositorio).

## Regenerarlo

```bash
cd video
npm install
./scripts/preparar_demo.sh     # copia aislada del sitio con datos 100 % ficticios en http://127.0.0.1:8001
node scripts/capturas.mjs      # capturas de pantalla → public/capturas/
python3 scripts/voz.py         # narración → public/voz/ (pip install edge-tts)
npm run render                 # → salida/tutorial.mp4
```

- Para ver y ajustar el video en el navegador: `npm run estudio`.
- **Cambiar lo que dice la voz o qué se resalta:** edite `guion.json`. Cada paso tiene su texto y su `vista`;
  en `focos`, `caja` es el elemento a resaltar (definido en `scripts/capturas.mjs`) y `en` la palabra de la narración
  en la que aparece el resaltado. Luego ejecute `python3 scripts/voz.py` y `npm run render`.
- Si cambia el diseño del sitio, repita `preparar_demo.sh` y `capturas.mjs`.

## Notas

- La demo usa su propia base de datos (`db_video_demo`) y nunca toca la del sitio. Cuentas de la demo:
  `admin@ejemplo.test`, `vocero@ejemplo.test`, `consultor@ejemplo.test`, clave `Ejemplo-2026`.
- Edge-TTS usa sin garantía el servicio de lectura en voz alta de Microsoft: el texto del guion se envía a sus servidores.
- Licencia de Remotion: gratuita para personas y organizaciones de hasta 3 empleados; revise sus condiciones vigentes.
