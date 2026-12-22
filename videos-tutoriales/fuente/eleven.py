# ElevenLabs para la voz de los videos (el usuario pidió usarla el 2026-12-22). La clave se lee del .env del proyecto que ya la tiene;
# nunca se imprime, ni se copia aquí.
import json, os, re, urllib.request, urllib.error
A = os.path.dirname(os.path.abspath(__file__)); RUTAS = os.path.join(A, '.eleven-env')   # una ruta por línea a un .env con ELEVENLABS_API_KEY; no se sube al repositorio
ENVS = os.environ['ELEVEN_ENV'].split(':') if os.environ.get('ELEVEN_ENV') else ([x.strip() for x in open(RUTAS, encoding='utf8') if x.strip()] if os.path.exists(RUTAS) else [])
def clave():
    for p in ENVS:
        if not os.path.exists(p): continue
        for l in open(p, encoding='utf8', errors='replace'):
            m = re.match(r'\s*(?:export )?ELEVENLABS_API_KEY\s*=\s*(.*)', l)
            if m and m.group(1).strip(): return m.group(1).strip().strip('"\'')
    raise SystemExit('No hay ELEVENLABS_API_KEY: pon en .eleven-env la ruta del .env que la tiene, o usa ELEVEN_ENV=/ruta/.env')
def pide(ruta, k, datos=None, metodo=None):
    r = urllib.request.Request('https://api.elevenlabs.io/v1/' + ruta, data=json.dumps(datos).encode() if datos is not None else None, method=metodo, headers={'xi-api-key': k, 'Content-Type': 'application/json', 'User-Agent': 'python'})
    try:
        with urllib.request.urlopen(r, timeout=110) as x: return x.status, x.read()
    except urllib.error.HTTPError as e: return e.code, e.read()
