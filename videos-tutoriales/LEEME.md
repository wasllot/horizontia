# Tutorial: tu curso SCORM, de principio a fin

`curso-scorm-de-principio-a-fin.mp4` es un solo video horizontal (1920×1080, 30 cuadros por segundo) con voz en español de México y la marca de Cuántica Agency. Las pantallas son capturas reales de la plataforma con un curso de ejemplo.

| Paso | Qué enseña |
|---|---|
| 1. Prepara el SCORM | Qué es, cómo exportarlo y por qué no hay que abrir el .zip |
| 2. Crea el curso | Datos básicos, portada y precio |
| 3. Sube tu lección | Secciones, lecciones, el paquete SCORM y qué hacer si sale un aviso en rojo |
| 4. Publica | Revisión final, envío y aprobación desde administración |
| 5. Edita | Volver a un curso publicado y reemplazar el SCORM por una versión nueva |
| 6. Así lo toma el alumno | Página pública, vista previa, aula, avance y certificado |

`TIEMPOS.md` dice en qué segundo empieza cada parte y qué se dice, por si hacen falta subtítulos.

En `material/` están los paquetes de ejemplo que salen en el video, útiles para practicar: `sistema-solar-scorm.zip`, su segunda versión `sistema-solar-v2.zip` y dos defectuosos para ver los avisos de error.

## Cambiar algo y volver a generar

Todo sale de `fuente/`. La web local solo hace falta para volver a grabar pantallas.

1. El guion está en `fuente/guiones/curso-scorm-de-principio-a-fin.cjs`. En cada `v.texto(rótulo, frase)`, lo primero es lo que se lee y lo segundo lo que dice la voz.
2. `node director.cjs <id>` calcula los tiempos. Cada rótulo dura lo que dura su frase.
3. `python3 narra.py <id> --probar` dice cuántas letras de ElevenLabs costaría. Las frases que no cambian no se vuelven a pedir.
4. `node render.cjs hoja <id> 6` saca un cuadro cada 6 segundos en `hojas/`, para revisar sin esperar al video.
5. `bash tuberia.sh <id>` hace todo: tiempos, voz, video, color y mezcla.

- La voz es de ElevenLabs (`mNeC4OvTsVHFLT8cOO4U`, en `narra.py`), pedida sin compresión a 48 kHz: hace falta el plan Pro. La clave no está aquí: `fuente/.eleven-env` (no se sube) dice en qué `.env` buscarla, o se indica con `ELEVEN_ENV=/ruta/.env`.
- Si cambia el diseño (`fuente/motor/src`), antes hay que correr `node render.cjs paquete`.
- Si cambia la plataforma, `bash grabaciones/todo.sh` graba de nuevo todas las pantallas: borra y crea otra vez el curso de ejemplo «Astronomía para principiantes» en la base local.
- La primera vez, en `fuente/motor`: `npm install`.
- Los videos, las pantallas grabadas (`capturas/`) y la voz (`voz/`) no se suben al repositorio por su peso. Quien lo clone tiene que grabar las pantallas y generar la voz de nuevo.
- `fuente/guiones/cortos/` guarda siete guiones más breves, sin voz, que este video reemplazó.
