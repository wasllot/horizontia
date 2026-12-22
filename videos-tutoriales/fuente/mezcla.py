#!/usr/bin/env python3
"""Pone la voz en el video acabado. Uso: python3 mezcla.py <id>
Cada frase entra en su segundo (tiempos/<id>.json), con el mismo volumen en todo el video (-16 LUFS, la medida habitual en web). La imagen no se vuelve a comprimir."""
import json, os, re, subprocess, sys
A = os.path.dirname(os.path.abspath(__file__)); D = os.path.dirname(A); FF = '/mnt/c/Program Files/Shotcut/ffmpeg.exe'; id = sys.argv[1]
w = lambda p: subprocess.check_output(['wslpath', '-w', os.path.dirname(p)]).decode().strip() + '\\' + os.path.basename(p)
T = json.load(open(f'{A}/tiempos/{id}.json', encoding='utf8')); V = T['voz']; dur = T['frames'] / T['fps']
assert V and all(x.get('archivo') for x in V), 'faltan frases por grabar'
for a, b in zip(V, V[1:]): assert a['t'] + a['dur'] <= b['t'] + 0.05, f"se enciman: {a['di'][:40]}"
def corre(*x): return subprocess.run([FF, '-hide_banner', '-y', *x], cwd='/mnt/c', stdin=subprocess.DEVNULL, capture_output=True, text=True, errors='replace')
ent = [y for x in V for y in ('-i', w(f"{A}/voz/{x['archivo']}"))]; n = len(V)
f = ''.join(f"[{i}:a]aresample=48000,aformat=channel_layouts=mono,afade=t=in:d=0.02,adelay={round(x['t'] * 1000)}[a{i}];" for i, x in enumerate(V)) + ''.join(f'[a{i}]' for i in range(n)) + f'amix=inputs={n}:normalize=0:duration=longest,apad,atrim=0:{dur:.3f}[o]'
voz = f'{A}/voz/{id}.wav'; r = corre(*ent, '-filter_complex', f, '-map', '[o]', '-c:a', 'pcm_s24le', w(voz)); assert r.returncode == 0, r.stderr[-900:]
# Se mide y se sube con una ganancia FIJA; un limitador suave recoge solo los picos. (loudnorm, si los picos no caben, pasa sin avisar a modo dinámico: sube y baja el nivel y la voz pierde calidad)
def mide(p): return json.loads(re.search(r'\{[^{}]*input_i[^{}]*\}', corre('-nostats', '-i', w(p), '-af', 'loudnorm=print_format=json', '-f', 'null', '-').stderr).group(0))
m = mide(voz); g = -16 - float(m['input_i'])
# La misma voz en los dos canales mide 3 dB más que en uno: se descuentan, y así los picos caben casi sin tocar el limitador
g -= 3.01; CADENA = f'aresample=192000,volume={g:.2f}dB,alimiter=limit=0.84:attack=4:release=60:level=disabled,aresample=48000,pan=stereo|c0=c0|c1=c0'
fin, tmp = f'{D}/{id}.mp4', f'{A}/salida/{id}-con-voz.mp4'
r = corre('-i', w(fin), '-i', w(voz), '-map', '0:v', '-map', '1:a', '-c:v', 'copy', '-af', CADENA, '-c:a', 'aac', '-b:a', '320k', '-metadata:s:a:0', 'language=spa', '-movflags', '+faststart', w(tmp)); assert r.returncode == 0, r.stderr[-900:]
os.replace(tmp, fin); q = mide(fin); print(f'final: {q["input_i"]} LUFS, pico {q["input_tp"]} dB, variación {q["input_lra"]} (voz original {m["input_lra"]})'); print(f'{id}: {n} frases, {dur:.1f} s, ganancia fija {g:+.1f} dB; {os.path.getsize(fin) / 1e6:.1f} MB')
