// El aula: cómo se hace una lección SCORM y cómo se mueve el avance del curso.
module.exports = (director) => {
    const MENU = { x: 0, y: 40, w: 900, h: 440 }, JUEGO = { x: 316, y: 128, w: 1112, h: 672 };   // la lista de lecciones y el reproductor, a buen tamaño
    const v = director('06-asi-lo-ve-el-alumno', 'aula');
    v.portada('Tutorial 6 de 7', 'Así lo ve|el alumno', 'Una lección SCORM en el aula, de principio a fin.', { pasos: 4 });
    v.seccion('El aula');
    v.texto('El alumno ve *las lecciones a la izquierda*'); v.mundo('bienvenida'); v.espera(0.8); v.plano(MENU, { max: 1.65 }); v.foco(['a', 'b'], { dur: 1.8 }); v.sinFoco();
    v.texto('Y arriba, *cuánto lleva del curso*'); v.plano('avance', { max: 1.8 }); v.foco('avance', { dur: 1.8 }); v.sinFoco();
    v.texto('Las lecciones de texto *se marcan al terminar*'); v.plano(['cabeza', 'completar'], { max: 1.6 }); v.clic('completar'); v.estado('bienvenida-lista'); v.guardaCursor(); v.plano('avance', { max: 1.8 }); v.foco('avance', { dur: 1.6 }); v.sinFoco();
    v.seccion('Abre el SCORM');
    v.texto('El SCORM se abre *dentro del aula*'); v.plano(MENU, { max: 1.65 }); v.clic('b'); v.estado('scorm'); v.guardaCursor(); v.plano(JUEGO, { alto: 830 }); v.espera(1);
    v.texto('Se puede ver *en pantalla completa*'); v.foco('pantalla', { dur: 1.8 }); v.sinFoco();
    v.seccion('Hazlo a tu ritmo');
    v.texto('Todo lo interactivo *funciona igual que en tu archivo*'); v.clic('empezar'); v.estado('planetas'); v.espera(0.7); v.clic('jupiter'); v.estado('jupiter', { pulso: ['dato'] }); v.espera(1.3);
    v.texto('También *las preguntas y sus respuestas*'); v.clic('seguir'); v.estado('pregunta'); v.espera(0.9); v.clic('op'); v.estado('acierto', { pulso: ['op'] }); v.guardaCursor(); v.espera(1.2);
    v.texto('Si sale a la mitad, *su avance queda guardado*'); v.plano('nota', { max: 1.5 }); v.foco('nota', { dur: 2 }); v.sinFoco();
    v.seccion('Termina');
    v.texto('Al terminar, *ve su resultado*'); v.plano(JUEGO, { alto: 830 }); v.estado('resultado'); v.foco('aro', { dur: 1.8 }); v.sinFoco();
    v.texto('La lección *se marca sola y el curso avanza*'); v.estado('terminada'); v.plano('avance', { max: 1.8 }); v.foco('avance', { dur: 2.2 }); v.sinFoco();
    v.texto('Con todo completo, *puede ver su certificado*'); v.foco('certificado', { dur: 1.8 }); v.sinFoco();
    v.texto('¿Quieres calificarlo tú? *Añade una lección de Test*'); v.plano({ x: 0, y: 0, w: 1440, h: 780 }, { max: 1.2 }); v.espera(2);
    v.cierre(3.4); v.guardar();
};
