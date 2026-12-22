// Qué es un SCORM, cómo exportarlo y qué revisar antes de subirlo.
module.exports = (director) => {
    const v = director('03-preparar-un-scorm', null);
    v.portada('Tutorial 3 de 7', 'Prepara tu|paquete SCORM', 'Qué es, cómo exportarlo y qué revisar antes de subirlo.', { pasos: 4 });
    v.seccion('Qué es');
    v.texto('Un SCORM es tu lección interactiva *en un solo archivo*');
    v.grafica('puente', { apps: ['Genially', 'iSpring', 'Storyline', 'Captivate'], guarda: ['Se abre en el aula', 'Cuenta en el avance'] }, { avanza: 2.6 });
    v.paso(1, 2.2);
    v.texto('Lo subes a tu curso y *el alumno la hace ahí mismo*'); v.paso(2, 2.8);
    v.seccion('Expórtalo');
    v.texto('En tu herramienta, *exporta o publica para LMS*');
    v.grafica('repaso', { puntos: [['Busca «Exportar» o «Publicar»', 'En Genially depende de tu plan'], ['Elige LMS y la versión SCORM 1.2', 'También se acepta SCORM 2004'], ['Guarda el archivo .zip', 'Es el que vas a subir, tal cual']] }, { avanza: 1.7 });
    v.paso(1, 2); v.texto('Te entrega un .zip, *y ese es tu paquete*'); v.paso(2, 1.8);
    v.seccion('Revísalo');
    v.texto('Dentro tiene que estar *imsmanifest.xml*');
    v.grafica('dentro', { zip: 'sistema-solar.zip', titulo: 'sistema-solar.zip', filas: [{ n: 'imsmanifest.xml', clave: 1 }, { n: 'index.html' }, { n: 'imágenes', carpeta: 1 }, { n: 'audio', carpeta: 1 }], nota: 'Es el índice: dice por dónde empieza la lección.' }, { avanza: 1.8 });
    v.paso(1, 2.4);
    v.seccion('Evita este error');
    v.texto('Si lo descomprimes y vuelves a comprimir, *cuidado*');
    v.grafica('comparar', {
        mal: { rotulo: 'Con una carpeta de más', titulo: 'mi-curso.zip', filas: [{ n: 'mi-curso', carpeta: 1, clave: 1, mal: 1 }, { n: 'imsmanifest.xml', nivel: 1 }, { n: 'index.html', nivel: 1 }] },
        bien: { rotulo: 'El manifiesto a la vista', titulo: 'mi-curso.zip', filas: [{ n: 'imsmanifest.xml', clave: 1 }, { n: 'index.html' }, { n: 'imágenes', carpeta: 1 }] },
    }, { avanza: 2.6 });
    v.texto('Mejor sube *el .zip original, sin abrirlo*'); v.paso(1, 2.6);
    v.cierre(3.4); v.guardar();
};
