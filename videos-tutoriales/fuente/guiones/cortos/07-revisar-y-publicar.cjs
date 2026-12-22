// Los últimos pasos: preguntas frecuentes, avisos, la lista de revisión y el envío.
module.exports = (director) => {
    const v = director('07-revisar-y-publicar', 'final');
    v.portada('Tutorial 7 de 7', 'Revisa y|publica', 'Los últimos pasos antes de abrir tu curso.', { pasos: 4 });
    v.seccion('Preguntas frecuentes');
    v.texto('En el paso 5 respondes *las dudas más comunes*'); v.mundo('faqs'); v.espera(0.9); v.plano('caja', { max: 1.4 }); v.foco('agregar', { dur: 1.6 }); v.sinFoco();
    v.texto('Es opcional: *puedes seguir y volver después*'); v.clic('guardar'); v.guardaCursor(); v.espera(0.8);
    v.seccion('Avisos');
    v.texto('El tablón es para *avisar algo a tus alumnos*'); v.mundo('avisos'); v.espera(1); v.plano('pasos', { max: 1.4 }); v.espera(1); v.plano('guardar', { max: 1.4 }); v.clic('guardar'); v.guardaCursor();
    v.seccion('Revisa');
    v.texto('El último paso comprueba *que no falte nada*'); v.mundo('revision'); v.espera(0.8); v.plano('obligatorio', { max: 1.55 }); v.foco('obligatorio', { dur: 2 });
    v.texto('Lo obligatorio tiene que estar *en verde*'); v.foco('c1', { dur: 1 }); v.foco('c5', { dur: 1.4 }); v.sinFoco();
    v.texto('Lo recomendado *ayuda a vender, pero no bloquea*'); v.plano('recomendado', { max: 1.7 }); v.foco('recomendado', { dur: 2 }); v.sinFoco();
    v.seccion('Envía');
    v.texto('Pulsa *Enviar a revisión*'); v.plano('enviar', { max: 1.45 }); v.foco('enviar', { dur: 0.9 }); v.sinFoco(); v.clic('enviar'); v.estado('enviado'); v.guardaCursor(); v.plano('hecho', { max: 1.45 }); v.espera(1);
    v.texto('El equipo lo revisa *y te avisa al publicarlo*'); v.espera(2);
    v.texto('En Mis cursos ves *en qué estado va*'); v.mundo('lista'); v.espera(0.5); v.plano('fila', { max: 1.6 }); v.foco('pastilla', { dur: 2 }); v.sinFoco();
    v.texto('Antes de enviar, *haz este repaso*'); v.grafica('repaso', { puntos: [['Título, descripción y categoría'], ['Imagen de portada y precio'], ['Todas las lecciones con contenido'], ['Tus SCORM abren en el aula']] }, { avanza: 0.9 }); v.paso(1, 0.9); v.paso(2, 0.9); v.paso(3, 2.4);
    v.cierre(3.4); v.guardar();
};
