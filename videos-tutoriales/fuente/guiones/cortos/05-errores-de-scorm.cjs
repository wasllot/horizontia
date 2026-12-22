// Los tres avisos reales al subir un paquete: qué significan y cómo se resuelven.
module.exports = (director) => {
    const v = director('05-errores-de-scorm', 'errores');
    v.portada('Tutorial 5 de 7', 'Si tu SCORM|no se carga', 'Los tres avisos más comunes y cómo resolverlos.', { pasos: 4 });
    v.seccion('Falta el archivo');
    v.texto('Si algo falla, el aviso sale *en rojo, bajo el recuadro*'); v.mundo('vacio'); v.espera(0.6); v.plano(['cuando', 'guardar'], { max: 1.65 }); v.clic('guardar'); v.estado('sin-archivo'); v.guardaCursor(); v.plano('zona', { max: 1.75 }); v.foco('error', { dur: 1.8 });
    v.texto('Este solo pide *elegir el .zip antes de guardar*'); v.foco('suelta', { dur: 2 }); v.sinFoco();
    v.seccion('No hay página de inicio');
    v.texto('El más común: *«No se encontró la página de inicio»*'); v.estado('carpeta-elegida'); v.espera(0.4); v.estado('carpeta', { pulso: ['error'] }); v.foco('error', { dur: 2.6, crece: 1.12 }); v.sinFoco();
    v.texto('Pasa cuando el contenido quedó *dentro de una carpeta*');
    v.grafica('comparar', { mal: { rotulo: 'Así no abre', titulo: 'sistema-solar.zip', filas: [{ n: 'sistema-solar', carpeta: 1, clave: 1, mal: 1 }, { n: 'imsmanifest.xml', nivel: 1 }, { n: 'index.html', nivel: 1 }] }, bien: { rotulo: 'Así sí', titulo: 'sistema-solar.zip', filas: [{ n: 'imsmanifest.xml', clave: 1 }, { n: 'index.html' }, { n: 'imágenes', carpeta: 1 }] } }, { avanza: 3 });
    v.texto('El manifiesto debe verse *al abrir el .zip*'); v.paso(1, 3);
    v.texto('Solución: *vuelve a exportar y sube ese .zip tal cual*'); v.grafica('repaso', { puntos: [['Exporta de nuevo como SCORM 1.2', 'Desde Genially, iSpring, Storyline…'], ['No descomprimas el archivo', 'Súbelo como te lo dio la herramienta'], ['Si ya lo abriste, comprime el contenido', 'Selecciona los archivos, no la carpeta']] }, { avanza: 1.5 }); v.paso(1, 1.5); v.paso(2, 2.4);
    v.seccion('Archivo dañado');
    v.usar('errores'); v.texto('*«No se pudo leer el archivo»*: llegó incompleto'); v.mundo('incompleto', { en: 'zona', max: 1.75, zoom: undefined }); v.espera(0.9); v.foco('error', { dur: 2.2, crece: 1.12 }); v.sinFoco();
    v.texto('Descárgalo otra vez *y espera a que termine*'); v.foco('nombre', { dur: 2.2 }); v.sinFoco();
    v.seccion('Vuelve a intentar');
    v.texto('Elige el archivo correcto *en el mismo recuadro*'); v.clic('suelta'); v.estado('bueno-elegido', { pulso: ['nombre'] }); v.guardaCursor(); v.espera(1);
    v.texto('Guarda la lección y *listo, paquete cargado*'); v.plano(['cuando', 'guardar'], { max: 1.65 }); v.clic('guardar'); v.espera(0.5); v.estado('bueno'); v.guardaCursor(); v.plano('zona', { max: 1.75 }); v.foco('cargado', { dur: 2 }); v.sinFoco();
    v.cierre(3.4); v.guardar();
};
