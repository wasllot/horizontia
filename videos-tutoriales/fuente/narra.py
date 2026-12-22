#!/usr/bin/env python3
"""Voz del tutorial con ElevenLabs, una petición por frase. Uso: python3 narra.py <id> [--probar]
Lee narra/<id>.json (lo escribe el director con las frases del guion), y deja voz/<id>/<huella>.wav y voz/<id>.json con la duración de cada una.
Las frases que no cambiaron no se vuelven a pedir: corregir una cuesta solo esa. --probar dice cuántas letras se gastarían, sin pedir nada."""
import base64, hashlib, json, os, sys, time, wave
from concurrent.futures import ThreadPoolExecutor
A = os.path.dirname(os.path.abspath(__file__)); sys.path.insert(0, A)
from eleven import clave, pide
VOZ, MODELO = 'mNeC4OvTsVHFLT8cOO4U', 'eleven_multilingual_v2'   # hombre, español de México; la eligió el usuario
FORMATO = 'pcm_48000'   # sin compresión (plan Pro de ElevenLabs): el único paso con pérdida es el AAC del video
AJUSTES = {'stability': 0.5, 'similarity_boost': 0.8, 'style': 0.1, 'use_speaker_boost': True}
# Cómo se dice lo que se escribe de otra forma
DICE = [('imsmanifest.xml', 'imsmanifest punto equis eme ele'), ('.zip', 'punto zip'), ('cuantica.agency', 'cuántica punto agency')]
def dicho(t):
    for a, b in DICE: t = t.replace(a, b)
    return ' '.join(t.split())
id = sys.argv[1]; O = json.load(open(f'{A}/narra/{id}.json', encoding='utf8')); L = [dicho(x) for x in O]; D = f'{A}/voz/{id}'; os.makedirs(D, exist_ok=True)
huella = lambda t: hashlib.md5(f'{VOZ}|{MODELO}|{FORMATO}|{json.dumps(AJUSTES)}|{t}'.encode()).hexdigest()[:14]
faltan = [i for i, t in enumerate(L) if not os.path.exists(f'{D}/{huella(t)}.json')]
print(f'{len(L)} frases, {sum(map(len, L))} letras; por pedir: {len(faltan)} frases, {sum(len(L[i]) for i in faltan)} letras', flush=True)
if '--probar' in sys.argv: raise SystemExit
k = clave() if faltan else None
def una(i):
    # previous/next_text: la entonación tiene en cuenta lo que va antes y después, aunque se pida frase por frase
    datos = {'text': L[i], 'model_id': MODELO, 'seed': 7, 'voice_settings': AJUSTES, 'previous_text': L[i - 1] if i else '', 'next_text': L[i + 1] if i + 1 < len(L) else ''}
    for intento in range(4):
        c, b = pide(f'text-to-speech/{VOZ}/with-timestamps?output_format={FORMATO}', k, datos)
        if c == 200:
            d = json.loads(b); h = huella(L[i]); pcm = base64.b64decode(d['audio_base64'])
            with wave.open(f'{D}/{h}.wav', 'wb') as w: w.setnchannels(1); w.setsampwidth(2); w.setframerate(int(FORMATO[4:])); w.writeframes(pcm)
            json.dump({'texto': L[i], 'dur': len(pcm) / 2 / int(FORMATO[4:])}, open(f'{D}/{h}.json', 'w', encoding='utf8'), ensure_ascii=False); return None
        if c not in (429, 500, 502, 503): break
        time.sleep(3 * (intento + 1))
    return f'frase {i + 1}: {c} {b[:200]!r}'
with ThreadPoolExecutor(2) as p: malas = [x for x in p.map(una, faltan) if x]
for x in malas: print('FALLO', x)
if malas: raise SystemExit(1)
R = {o: {'archivo': f'{id}/{huella(t)}.wav', 'dur': round(json.load(open(f'{D}/{huella(t)}.json', encoding='utf8'))['dur'], 3)} for o, t in zip(O, L)}
json.dump(R, open(f'{A}/voz/{id}.json', 'w', encoding='utf8'), indent=0, ensure_ascii=False); print('voz lista:', round(sum(r['dur'] for r in R.values()), 1), 's')
