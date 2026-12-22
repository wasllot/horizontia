# La segunda versión de la lección de ejemplo, para enseñar «Reemplazar»: una pregunta más y el rótulo «Versión 2» en la portada.
import os, zipfile
A = os.path.dirname(os.path.abspath(__file__)); D = A + '/sistema-solar/'; h = open(D + 'index.html', encoding='utf8').read()
for a, b in (('>Lección interactiva<', '>Lección interactiva · Versión 2<'), ('responde tres preguntas', 'responde cuatro preguntas'),
             ("['Hielo y roca','Solo gas','Metal'],0]]", "['Hielo y roca','Solo gas','Metal'],0],['¿Qué planeta tiene vida conocida?',['Marte','Venus','Tierra'],2]]")):
    assert h.count(a) == 1, a; h = h.replace(a, b)
with zipfile.ZipFile(A + '/sistema-solar-v2.zip', 'w', zipfile.ZIP_DEFLATED) as z:
    z.write(D + 'imsmanifest.xml', 'imsmanifest.xml'); z.writestr('index.html', h); z.write(D + 'roboto.woff2', 'roboto.woff2')
print('sistema-solar-v2.zip listo')
