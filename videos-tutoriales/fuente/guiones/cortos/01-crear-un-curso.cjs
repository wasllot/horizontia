// Del botón «Crear curso» al precio: los tres primeros pasos del asistente.
module.exports = (director) => {
    const v = director('01-crear-un-curso', 'lista');
    v.portada('Tutorial 1 de 7', 'Crea tu curso|desde cero', 'Los datos, la portada y el precio.', { pasos: 5 });
    v.seccion('Empieza');
    v.texto('Entra a Mis cursos y pulsa *Crear curso*');
    v.mundo('lista'); v.espera(0.9); v.plano('crear', { max: 1.6 }); v.foco('crear', { dur: 1 }); v.clic('crear');
    v.seccion('Datos básicos');
    v.usar('datos'); v.texto('Un asistente te lleva *en siete pasos*'); v.mundo('vacio'); v.espera(0.6); v.plano('pasos', { max: 1.5 }); v.foco('pasos', { dur: 1.6 }); v.sinFoco();
    v.texto('Elige cómo se imparte: *en línea, presencial o híbrido*'); v.plano('modalidad'); v.foco('modalidad', { dur: 1.4 }); v.foco('enlinea', { dur: 1.2 }); v.sinFoco();
    v.texto('Un título claro, *que se entienda a la primera*'); v.plano(['titulo', 'subtitulo'], { max: 1.8 }); v.clic('entradaTitulo'); v.teclea('titulo', { cps: 13 }); v.clic('entradaSub'); v.teclea('subtitulo', { cps: 14 }); v.espera(0.4);
    v.texto('Describe qué aprenderá el alumno, *hasta 500 caracteres*'); v.guardaCursor(); v.plano('descripcion', { max: 1.7 }); v.clic('editable', { fy: 0.2, fx: 0.4 }); v.teclea('descripcion', { cps: 18 }); v.espera(0.8); v.estado('escrito');
    v.texto('Clasifícalo para que *lo encuentren en el catálogo*'); v.guardaCursor(); v.plano('clasificacion', { max: 1.6 }); v.clic('categoria'); v.estado('categorias'); v.espera(0.6); v.clic('opcion'); v.estado('categoria', { pulso: ['categoria'] }); v.espera(0.6); v.guardaCursor();
    v.estado('clasificado', { pulso: ['sub', 'tipo', 'nivel', 'idioma'] }); v.foco(['sub', 'tipo', 'nivel', 'idioma'], { dur: 1.6 }); v.sinFoco();
    v.texto('Escribe al menos *tres objetivos de aprendizaje*'); v.plano('objetivos'); v.estado('objetivos', { pulso: ['objetivos'] }); v.foco('objetivos', { dur: 2.2 }); v.sinFoco();
    v.texto('Y pasa al siguiente con *Guardar y continuar*'); v.plano('guardar', { max: 1.5 }); v.clic('guardar');
    v.seccion('Portada');
    v.usar('medios'); v.texto('Sube la imagen de portada: *es lo primero que verán*'); v.mundo('vacio'); v.espera(0.4); v.plano('portada', { max: 1.6 }); v.clic('zona'); v.estado('lista', { pulso: ['portada'] }); v.guardaCursor(); v.plano('portada', { max: 1.5 }); v.espera(1.2);
    v.texto('El video promocional *es opcional*'); v.plano('promo', { max: 1.45 }); v.foco('promo', { dur: 1.2 }); v.foco('enlace', { dur: 1.4 }); v.sinFoco(); v.clic('guardar');
    v.seccion('Precio');
    v.usar('precio'); v.texto('Decide si el curso es *de pago o gratuito*'); v.mundo('vacio'); v.espera(0.3); v.plano(['pago', 'gratis'], { max: 1.7 }); v.foco('pago', { dur: 1.1 }); v.foco('gratis', { dur: 1.1 }); v.sinFoco();
    v.texto('Escribe el precio *en pesos mexicanos*'); v.plano('cajaPrecio', { max: 1.6 }); v.clic('precio'); v.teclea('precio', { cps: 5 }); v.espera(0.5); v.guardaCursor(); v.estado('puesto');
    v.texto('Si quieres, añade *un descuento de lanzamiento*'); v.plano('descuentos', { max: 1.6 }); v.foco('descuentos', { dur: 1.3 }); v.sinFoco(); v.clic('d20'); v.estado('descuento', { pulso: ['d20'] }); v.espera(1.2);
    v.seccion('Listo');
    v.texto('Guarda: *ya tienes la base de tu curso*'); v.plano('guardar', { max: 1.35 }); v.clic('guardar'); v.guardaCursor(); v.espera(0.6);
    v.texto('Lo que sigue: *agregar secciones y lecciones*'); v.grafica('repaso', { puntos: [['Datos básicos', 'Título, descripción, categoría y objetivos'], ['Portada', 'Y un video promocional, si lo tienes'], ['Precio', 'De pago, gratuito o con descuento']] }, { avanza: 0.8 }); v.paso(1, 0.8); v.paso(2, 2.4);
    v.cierre(3.4); v.guardar();
};
