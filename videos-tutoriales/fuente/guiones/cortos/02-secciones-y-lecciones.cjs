// El constructor de contenido: la primera sección, la primera lección y para qué sirve cada tipo.
module.exports = (director) => {
    const v = director('02-secciones-y-lecciones', 'contenido');
    v.portada('Tutorial 2 de 7', 'Secciones|y lecciones', 'Ordena tu curso y elige el tipo de cada lección.', { pasos: 4 });
    v.seccion('Una sección');
    v.texto('En el paso 4 armas *el contenido del curso*'); v.mundo('vacio'); v.espera(1); v.vista('caja'); v.espera(0.6);
    v.texto('Las secciones son *los capítulos de tu curso*'); v.plano('esquema', { max: 1.9, llena: 0.6 }); v.clic('nueva'); v.estado('nueva-seccion'); v.espera(0.3); v.clic('campo'); v.teclea('seccion', { cps: 11 }); v.clic('crear'); v.estado('seccion', { pulso: ['seccion'] }); v.guardaCursor(); v.espera(0.9);
    v.seccion('Una lección');
    v.texto('Dentro de cada sección *van las lecciones*'); v.clic('anadir'); v.estado('nueva-leccion'); v.espera(0.3); v.clic('campo'); v.teclea('leccion', { cps: 12 }); v.clic('crear'); v.estado('leccion', { pulso: ['leccionA'] }); v.guardaCursor(); v.espera(0.8);
    v.seccion('Elige el tipo');
    v.texto('Cada lección puede ser *de cinco tipos*'); v.plano('tipos', { max: 1.75 }); v.foco('tipos', { dur: 1.6 });
    v.texto('*Video*: súbelo o pega un enlace'); v.vista('editor'); v.foco('t0', { dur: 1 }); v.foco(v.alto('form', 400), { dur: 1.6 }); v.sinFoco();
    v.texto('*Test*: preguntas con calificación'); v.clic('t2'); v.estado('test'); v.guardaCursor(); v.foco(v.alto('form', 400), { dur: 2 }); v.sinFoco();
    v.texto('*En vivo*: una clase con fecha y hora'); v.clic('t3'); v.estado('vivo'); v.guardaCursor(); v.foco(v.alto('form', 400), { dur: 2 }); v.sinFoco();
    v.texto('*SCORM*: contenido interactivo hecho en otra herramienta'); v.clic('t4'); v.estado('tipo-scorm'); v.guardaCursor(); v.foco('zona', { dur: 2 }); v.sinFoco();
    v.texto('*Artículo*: texto, imágenes y enlaces'); v.clic('t1'); v.estado('articulo'); v.guardaCursor(); v.foco(v.alto('form', 400), { dur: 1.6 }); v.sinFoco();
    v.seccion('Guárdala');
    v.texto('Escribe el contenido *ahí mismo*'); v.teclea('articulo', { cps: 20 }); v.espera(0.4); v.estado('articulo-escrito');
    v.texto('Y pulsa *Guardar lección*'); v.plano('guardar', { max: 1.6 }); v.clic('guardar'); v.estado('articulo-listo', { pulso: ['estadoL'] }); v.guardaCursor(); v.plano('estadoL', { max: 1.7 }); v.foco('estadoL', { dur: 1.4 }); v.sinFoco();
    v.texto('La etiqueta verde confirma que *está completa*'); v.vista('caja'); v.foco('leccionA', { dur: 1.4 }); v.sinFoco(); v.espera(0.5);
    v.cierre(3.4); v.guardar();
};
