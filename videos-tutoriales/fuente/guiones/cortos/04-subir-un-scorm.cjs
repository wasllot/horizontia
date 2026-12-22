// La lección SCORM de principio a fin: tipo, archivo, duración, fecha límite y vista previa.
module.exports = (director) => {
    const v = director('04-subir-un-scorm', 'contenido');
    v.portada('Tutorial 4 de 7', 'Sube una|lección SCORM', 'Del archivo .zip a la lección lista para tus alumnos.', { pasos: 5 });
    v.seccion('Crea la lección');
    v.texto('Abre tu curso en *el paso 4, Contenido*'); v.mundo('articulo-listo'); v.espera(0.8); v.plano('pasos', { max: 1.5 }); v.foco('pasos', { dur: 1.2 }); v.sinFoco();
    v.texto('Pulsa *Añadir lección* y ponle nombre'); v.plano('esquema', { max: 1.9, llena: 0.6 }); v.clic('anadir'); v.estado('leccion-b', { pulso: ['leccionB'] }); v.guardaCursor(); v.foco('leccionB', { dur: 1.4 }); v.sinFoco();
    v.seccion('Tipo SCORM');
    v.texto('En los tipos de lección, elige *SCORM*'); v.plano('tipos', { max: 1.75 }); v.clic('t4'); v.estado('scorm', { pulso: ['t4'] }); v.guardaCursor(); v.espera(1);
    v.seccion('Sube el .zip');
    v.texto('Haz clic en el recuadro y *busca tu archivo .zip*'); v.plano('zona', { max: 1.75 }); v.foco('suelta', { dur: 1.2 }); v.sinFoco(); v.clic('suelta'); v.estado('scorm-elegido', { pulso: ['nombre'] }); v.guardaCursor();
    v.texto('Aquí aparece su nombre: *todavía falta guardar*'); v.foco('nombre', { dur: 2 }); v.sinFoco();
    v.texto('Pulsa *Guardar lección* y espera un momento'); v.plano(['cuando', 'guardar'], { max: 1.65 }); v.clic('guardar'); v.guardaCursor(); v.espera(0.9); v.estado('scorm-listo');
    v.texto('El aviso verde dice que *el paquete ya está cargado*'); v.plano('zona', { max: 1.75 }); v.foco('cargado', { dur: 1.8 });
    v.texto('¿Tienes una versión nueva? *Usa Reemplazar*'); v.foco('reemplazar', { dur: 1.8 }); v.sinFoco();
    v.seccion('Afina los detalles');
    v.texto('Indica *cuántos minutos toma*, para medir el avance'); v.plano('cajaDur', { max: 1.8 }); v.clic('duracion'); v.estado('duracion', { pulso: ['duracion'] }); v.guardaCursor(); v.foco('cajaDur', { dur: 1.6 }); v.sinFoco();
    v.texto('Si quieres, pon *una fecha límite*'); v.plano('fecha', { max: 1.75 }); v.clic('cuando'); v.estado('fecha', { pulso: ['fecha'] }); v.guardaCursor(); v.foco('fecha', { dur: 2 }); v.sinFoco();
    v.texto('*Vista previa gratuita*: se ve sin comprar el curso'); v.plano(['previa', 'guardar'], { max: 1.7 }); v.clic('previa', { fx: 0.1 }); v.estado('previa', { pulso: ['previa'] }); v.guardaCursor(); v.espera(1.2);
    v.seccion('Guarda');
    v.texto('Guarda otra vez *para conservar los cambios*'); v.clic('guardar'); v.estado('final'); v.guardaCursor(); v.espera(0.6);
    v.texto('*Completa*: tu lección SCORM está lista'); v.vista('caja'); v.foco('leccionB', { dur: 1.4 }); v.foco('estadoL', { dur: 1.4 }); v.sinFoco(); v.espera(0.4);
    v.cierre(3.4); v.guardar();
};
