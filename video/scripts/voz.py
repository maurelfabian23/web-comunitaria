"""Genera la narración de cada paso del guion con Edge-TTS.

Salida:
  public/voz/<escena>-<n>.mp3   audio de cada paso
  public/voz/tiempos.json       duración de cada audio y el instante de cada palabra (para resaltados y subtítulos)

Uso: python3 scripts/voz.py [--todo]   (sin --todo solo regenera los pasos cuyo texto cambió)
Nota: Edge-TTS usa el servicio de lectura en voz alta de Microsoft; el texto del guion se envía a sus servidores.
"""
import asyncio
import hashlib
import json
import subprocess
import sys
from pathlib import Path

import edge_tts

VIDEO = Path(__file__).resolve().parent.parent
SALIDA = VIDEO / "public" / "voz"
TIEMPOS = SALIDA / "tiempos.json"


def duracion(mp3: Path) -> float:
    """Duración real con el ffprobe que trae Remotion."""
    r = subprocess.run(["npx", "remotion", "ffprobe", "-v", "error", "-show_entries", "format=duration",
                        "-of", "csv=p=0", str(mp3)], cwd=VIDEO, capture_output=True, text=True, check=True)
    return float(r.stdout.strip().splitlines()[-1])


async def generar(texto: str, voz: str, velocidad: str, destino: Path) -> list:
    palabras = []
    com = edge_tts.Communicate(texto, voz, rate=velocidad, boundary="WordBoundary")
    with destino.open("wb") as f:
        async for trozo in com.stream():
            if trozo["type"] == "audio":
                f.write(trozo["data"])
            elif trozo["type"] == "WordBoundary":
                palabras.append({"t": round(trozo["offset"] / 1e7, 3), "d": round(trozo["duration"] / 1e7, 3),
                                 "texto": trozo["text"]})
    return palabras


async def main():
    guion = json.loads((VIDEO / "guion.json").read_text(encoding="utf-8"))
    SALIDA.mkdir(parents=True, exist_ok=True)
    previos = json.loads(TIEMPOS.read_text(encoding="utf-8")) if TIEMPOS.exists() and "--todo" not in sys.argv else {}
    tiempos = {}
    for escena in guion["escenas"]:
        for n, paso in enumerate(escena["pasos"], 1):
            pid = f"{escena['id']}-{n}"
            huella = hashlib.sha1(f"{guion['voz']}|{guion['velocidad']}|{paso['texto']}".encode()).hexdigest()
            mp3 = SALIDA / f"{pid}.mp3"
            if pid in previos and previos[pid]["huella"] == huella and mp3.exists():
                tiempos[pid] = previos[pid]
                continue
            palabras = await generar(paso["texto"], guion["voz"], guion["velocidad"], mp3)
            tiempos[pid] = {"huella": huella, "duracion": duracion(mp3), "palabras": palabras}
            print(f"  ✓ {pid}  {tiempos[pid]['duracion']:.1f} s")
    TIEMPOS.write_text(json.dumps(tiempos, ensure_ascii=False, indent=1), encoding="utf-8")
    total = sum(t["duracion"] for t in tiempos.values())
    print(f"Listo: {len(tiempos)} audios, {total / 60:.1f} min de narración")


asyncio.run(main())
