// El tutorial completo para el cliente: crear, publicar, editar y tomar un curso con una lección SCORM. Con voz: v.texto(rótulo, lo que se dice).
module.exports = (director) => {
    const MENU = { x: 0, y: 40, w: 900, h: 440 }, JUEGO = { x: 316, y: 128, w: 1112, h: 672 };   // la lista de lecciones y el reproductor
    const v = director('curso-scorm-de-principio-a-fin', 'lista');
    v.portada('Tutorial', 'Tu curso SCORM|de principio a fin', 'Créalo, publícalo, edítalo y mira cómo lo toma un alumno.', { pasos: 6, di: 'En este tutorial vas a crear un curso con una lección SCORM, publicarlo, editarlo, y ver cómo lo toma un alumno.' });

    v.seccion('Prepara el SCORM');
    v.texto('Un SCORM es tu lección interactiva *en un archivo*', 'Un SCORM es una lección interactiva guardada en un solo archivo. La haces en herramientas como Genially, iSpring, Storyline o Captivate.');
    v.grafica('puente', { apps: ['Genially', 'iSpring', 'Storyline', 'Captivate'], guarda: ['Se abre en el aula', 'Cuenta en el avance'] }, { avanza: 4.2 }); v.paso(1, 3);
    v.texto('Lo subes y *el alumno la hace ahí mismo*', 'Tú subes ese archivo a Horizontia, y el alumno hace la lección dentro del aula, sin instalar nada.'); v.paso(2, 2.8);
    v.texto('En tu herramienta, *exporta para LMS*', 'En tu herramienta, busca la opción de exportar o publicar para LMS, y elige SCORM uno punto dos. También se acepta SCORM dos mil cuatro.');
    v.grafica('repaso', { puntos: [['Busca «Exportar» o «Publicar»', 'En Genially depende de tu plan'], ['Elige LMS y la versión SCORM 1.2', 'También se acepta SCORM 2004'], ['Guarda el archivo .zip', 'Es el que vas a subir, tal cual']] }, { avanza: 3.2 }); v.paso(1, 4.2); v.paso(2, 0.8);
    v.texto('Sube *el .zip original, sin abrirlo*', 'Obtienes un archivo punto zip. Súbelo tal cual. Si lo descomprimes y lo vuelves a comprimir, puede quedar dentro de una carpeta, y así no abre.');
    v.grafica('comparar', {
        mal: { rotulo: 'Con una carpeta de más', titulo: 'mi-curso.zip', filas: [{ n: 'mi-curso', carpeta: 1, clave: 1, mal: 1 }, { n: 'imsmanifest.xml', nivel: 1 }, { n: 'index.html', nivel: 1 }] },
        bien: { rotulo: 'Tal como se exportó', titulo: 'mi-curso.zip', filas: [{ n: 'imsmanifest.xml', clave: 1 }, { n: 'index.html' }, { n: 'imágenes', carpeta: 1 }] },
    }, { avanza: 4.4 }); v.paso(1, 2);

    v.seccion('Crea el curso');
    v.texto('Entra a Mis cursos y pulsa *Crear curso*', 'Ahora sí, a crear el curso. Entra a Mis cursos y pulsa Crear curso.');
    v.mundo('lista'); v.espera(1.2); v.plano('crear', { max: 1.6 }); v.foco('crear', { dur: 0.8 }); v.sinFoco(); v.clic('crear');
    v.usar('datos'); v.texto('Un asistente te lleva *en siete pasos*', 'Se abre un asistente de siete pasos. En el primero eliges si el curso es en línea, presencial o híbrido.');
    v.mundo('vacio'); v.espera(0.5); v.plano('pasos', { max: 1.5 }); v.foco('pasos', { dur: 1.4 }); v.sinFoco(); v.plano('modalidad'); v.foco('modalidad', { dur: 1.4 }); v.sinFoco();
    v.texto('Escribe *el título y el subtítulo*', 'Escribe un título claro, y un subtítulo que diga qué se va a aprender.');
    v.plano(['titulo', 'subtitulo'], { max: 1.8 }); v.clic('entradaTitulo'); v.teclea('titulo', { cps: 18 }); v.clic('entradaSub'); v.teclea('subtitulo', { cps: 20 }); v.guardaCursor();
    v.texto('Describe el curso *en pocas líneas*', 'Luego describe el curso en pocas líneas. Tienes hasta quinientos caracteres.');
    v.plano('descripcion', { max: 1.7 }); v.clic('editable', { fy: 0.2, fx: 0.4 }); v.teclea('descripcion', { cps: 22 }); v.espera(0.2); v.estado('escrito'); v.guardaCursor();
    v.texto('Clasifícalo para que *lo encuentren fácil*', 'Elige la categoría, el nivel y el idioma, para que lo encuentren fácil en el catálogo.');
    v.plano('clasificacion', { max: 1.6 }); v.clic('categoria'); v.estado('categorias'); v.espera(0.4); v.clic('opcion'); v.estado('categoria', { pulso: ['categoria'] }); v.guardaCursor(); v.espera(0.3); v.estado('clasificado', { pulso: ['sub', 'tipo', 'nivel', 'idioma'] }); v.foco(['sub', 'tipo', 'nivel', 'idioma'], { dur: 1 }); v.sinFoco();
    v.texto('Escribe *tres objetivos de aprendizaje*', 'Y escribe al menos tres objetivos: lo que el alumno va a saber hacer al terminar. Después, Guardar y continuar.');
    v.plano('objetivos'); v.estado('objetivos', { pulso: ['objetivos'] }); v.foco('objetivos', { dur: 2.6 }); v.sinFoco(); v.plano('guardar', { max: 1.5 }); v.clic('guardar');
    v.usar('medios'); v.texto('Sube *la imagen de portada*', 'En el segundo paso subes la imagen de portada: es lo primero que se ve en el catálogo. El video promocional es opcional.');
    v.mundo('vacio'); v.espera(0.3); v.plano('portada', { max: 1.6 }); v.clic('zona'); v.estado('lista', { pulso: ['portada'] }); v.guardaCursor(); v.espera(1.6); v.plano('promo', { max: 1.45 }); v.foco('promo', { dur: 1.2 }); v.sinFoco(); v.clic('guardar');
    v.usar('precio'); v.texto('Pon el precio *en pesos mexicanos*', 'En el tercero decides si es de pago o gratuito, escribes el precio en pesos y, si quieres, añades un descuento.');
    v.mundo('vacio'); v.plano(['pago', 'gratis'], { max: 1.7 }); v.foco('pago', { dur: 0.8 }); v.foco('gratis', { dur: 0.7 }); v.sinFoco(); v.plano('cajaPrecio', { max: 1.6 }); v.clic('precio'); v.teclea('precio', { cps: 6 }); v.guardaCursor(); v.estado('puesto'); v.plano('descuentos', { max: 1.6 }); v.clic('d20'); v.estado('descuento', { pulso: ['d20'] }); v.guardaCursor(); v.espera(0.8);

    v.seccion('Sube tu lección');
    v.usar('contenido'); v.texto('El contenido va *en secciones*', 'El cuarto paso es el contenido. Crea una sección, que es como un capítulo, y ponle nombre.');
    v.mundo('vacio'); v.espera(0.9); v.plano('esquema', { max: 1.9, llena: 0.6 }); v.clic('nueva'); v.estado('nueva-seccion'); v.clic('campo'); v.teclea('seccion', { cps: 14 }); v.clic('crear'); v.estado('seccion', { pulso: ['seccion'] }); v.guardaCursor();
    v.texto('Dentro van las lecciones, *de cinco tipos*', 'Dentro van las lecciones. Pueden ser videos, artículos, tests, clases en vivo o SCORM. Aquí empezamos con un artículo de bienvenida.');
    v.clic('anadir'); v.estado('nueva-leccion'); v.clic('campo'); v.teclea('leccion', { cps: 18 }); v.clic('crear'); v.estado('leccion', { pulso: ['leccionA'] }); v.guardaCursor(); v.plano('tipos', { max: 1.75 }); v.foco('tipos', { dur: 1.6 }); v.sinFoco(); v.clic('t1'); v.estado('articulo-listo'); v.guardaCursor(); v.vista('caja'); v.espera(0.4);
    v.texto('Añade otra lección *y elige SCORM*', 'Ahora añade otra lección, ponle nombre, y en los tipos elige SCORM.');
    v.plano('esquema', { max: 1.9, llena: 0.6 }); v.clic('anadir'); v.estado('leccion-b', { pulso: ['leccionB'] }); v.guardaCursor(); v.espera(0.5); v.plano('tipos', { max: 1.75 }); v.clic('t4'); v.estado('scorm', { pulso: ['t4'] }); v.guardaCursor();
    v.texto('Haz clic y *busca tu archivo .zip*', 'Haz clic en el recuadro y busca tu archivo punto zip. Cuando aparezca su nombre, todavía falta guardar.');
    v.plano('zona', { max: 1.75 }); v.foco('suelta', { dur: 1 }); v.sinFoco(); v.clic('suelta'); v.estado('scorm-elegido', { pulso: ['nombre'] }); v.guardaCursor(); v.foco('nombre', { dur: 2 }); v.sinFoco();
    v.texto('Pulsa *Guardar lección*', 'Pulsa Guardar lección. El aviso verde confirma que tu paquete ya está cargado.');
    v.plano(['cuando', 'guardar'], { max: 1.65 }); v.clic('guardar'); v.guardaCursor(); v.espera(0.4); v.estado('scorm-listo'); v.plano('zona', { max: 1.75 }); v.foco('cargado', { dur: 1.8 }); v.sinFoco();
    v.texto('Indica *la duración y la fecha límite*', 'Indica cuántos minutos toma, porque con eso se calcula el avance. Si quieres, pon también una fecha límite.');
    v.plano('cajaDur', { max: 1.8 }); v.clic('duracion'); v.estado('duracion', { pulso: ['duracion'] }); v.guardaCursor(); v.foco('cajaDur', { dur: 1.5 }); v.sinFoco(); v.plano('fecha', { max: 1.75 }); v.clic('cuando'); v.estado('fecha', { pulso: ['fecha'] }); v.guardaCursor(); v.espera(0.5);
    v.texto('La vista previa *se prueba sin comprar*', 'Y con la vista previa gratuita, cualquiera puede probar esta lección antes de comprar el curso. Guarda otra vez, y listo.');
    v.plano(['previa', 'guardar'], { max: 1.7 }); v.clic('previa', { fx: 0.1 }); v.estado('previa', { pulso: ['previa'] }); v.espera(1.6); v.clic('guardar'); v.estado('final'); v.guardaCursor(); v.vista('caja'); v.foco('leccionB', { dur: 1.2 }); v.sinFoco();
    v.usar('errores'); v.texto('¿Un aviso en rojo? *Vuelve a exportar*', 'Si sale un aviso en rojo, casi siempre es el archivo: quedó dentro de una carpeta, o se descargó incompleto. Vuelve a exportarlo, y súbelo sin abrirlo.');
    v.mundo('carpeta', { en: 'zona', max: 1.75, zoom: undefined }); v.espera(0.4); v.foco('error', { dur: 3.4, crece: 1.1 }); v.sinFoco(); v.estado('incompleto', { pulso: ['error'] }); v.espera(2); v.estado('bueno', { pulso: ['cargado'] }); v.espera(0.8);

    v.seccion('Publica');
    v.usar('final'); v.texto('Preguntas y avisos *son opcionales*', 'Los pasos cinco y seis son opcionales: preguntas frecuentes, y avisos para tus alumnos.');
    v.mundo('faqs'); v.espera(0.6); v.plano('caja', { max: 1.4 }); v.foco('agregar', { dur: 1 }); v.sinFoco(); v.mundo('avisos'); v.espera(1.2);
    v.texto('El último paso *revisa que no falte nada*', 'El último paso revisa que no falte nada. Cuando lo obligatorio esté en verde, pulsa Enviar a revisión.');
    v.mundo('revision'); v.espera(0.4); v.plano('obligatorio', { max: 1.55 }); v.foco('obligatorio', { dur: 2 }); v.sinFoco(); v.plano('enviar', { max: 1.45 }); v.clic('enviar'); v.estado('enviado'); v.guardaCursor(); v.plano('hecho', { max: 1.45 }); v.espera(0.4);
    v.usar('admin'); v.texto('Administración *lo aprueba*', 'Desde la cuenta de administración, entra a Todos los cursos y pulsa Aprobar curso. En ese momento queda publicado.');
    v.mundo('revision'); v.espera(1); v.plano({ x: 300, y: 90, w: 1100, h: 300 }, { max: 1.6 }); v.foco('fila', { dur: 1.3 }); v.sinFoco(); v.clic('aprobar'); v.estado('activo', { pulso: ['estado'] }); v.guardaCursor(); v.espera(0.9);

    v.seccion('Edita');
    v.usar('editar'); v.texto('Para cambiar algo, *pulsa ⋯ y Editar*', '¿Necesitas cambiar algo? En Mis cursos, abre el menú de los tres puntos y pulsa Editar.');
    v.mundo('lista'); v.espera(0.9); v.plano({ x: 780, y: 380, w: 620, h: 350 }, { max: 1.8 }); v.clic('menu'); v.estado('menu'); v.espera(0.4); v.foco('editar', { dur: 0.8 }); v.sinFoco(); v.clic('editar');
    v.texto('Vuelves *al mismo asistente*', 'Vuelves al mismo asistente, con todo lo que ya escribiste. Cambia el título, la portada o el precio, y guarda.');
    v.mundo('datos'); v.espera(0.8); v.plano('pasos', { max: 1.5 }); v.foco('pasos', { dur: 1.6 }); v.sinFoco(); v.vista('caja'); v.espera(1);
    v.texto('¿Versión nueva del SCORM? *Usa Reemplazar*', 'Si tienes una versión nueva de tu SCORM, abre la lección, pulsa Reemplazar y elige el archivo nuevo.');
    v.mundo('contenido'); v.plano('esquema', { max: 1.9, llena: 0.6 }); v.clic('leccionB'); v.estado('leccion'); v.guardaCursor(); v.plano('zona', { max: 1.75 }); v.foco('reemplazar', { dur: 0.9 }); v.sinFoco(); v.clic('reemplazar'); v.estado('elegido', { pulso: ['nombre'] }); v.guardaCursor(); v.espera(0.4);
    v.texto('Ajusta la duración *y guarda la lección*', 'Ajusta la duración, si cambió, y guarda la lección. El paquete nuevo sustituye al anterior.');
    v.plano('cajaDur', { max: 1.8 }); v.clic('duracion'); v.estado('duracion', { pulso: ['duracion'] }); v.espera(0.4); v.plano(['previa', 'guardar'], { max: 1.7 }); v.clic('guardar'); v.estado('guardado'); v.guardaCursor(); v.plano('zona', { max: 1.75 }); v.foco('cargado', { dur: 1 }); v.sinFoco();
    v.texto('El curso *sigue publicado*', 'No hace falta enviarlo a revisión otra vez. El curso sigue publicado, y quien ya había terminado la lección conserva su avance.');
    v.mundo('publicado'); v.espera(0.6); v.plano({ x: 290, y: 190, w: 1110, h: 300 }, { max: 1.5 }); v.foco('estado', { dur: 2.2 }); v.sinFoco(); v.plano('enviar', { max: 1.45 }); v.foco('enviar', { dur: 1.2 }); v.sinFoco();

    v.seccion('Así lo toma el alumno');
    v.usar('publica'); v.texto('Así se ve *en el catálogo*', 'Así queda la página de tu curso. El alumno ve el precio y el programa, y puede probar la lección de vista previa antes de comprar.');
    v.mundo('curso'); v.espera(1.6); v.plano('comprar', { max: 1.4 }); v.foco('comprar', { dur: 0.9 }); v.sinFoco(); v.plano('leccion', { max: 1.6 }); v.foco('previa', { dur: 0.7 }); v.sinFoco(); v.clic('previa'); v.mundo('previa', { en: 'ventana', max: 1.35, zoom: undefined, entra: 'sube' }); v.espera(0.8);
    v.usar('aula'); v.texto('En el aula, *sus lecciones y su avance*', 'Al entrar al aula, tiene las lecciones a la izquierda y, arriba, cuánto lleva del curso.');
    v.mundo('bienvenida'); v.espera(0.5); v.plano(MENU, { max: 1.65 }); v.foco(['a', 'b'], { dur: 1.5 }); v.sinFoco(); v.plano('avance', { max: 1.8 }); v.foco('avance', { dur: 1 }); v.sinFoco();
    v.texto('La lección se abre *ahí mismo*', 'Abre la lección SCORM y empieza a trabajar ahí mismo. Esta ya es la versión dos, la que acabamos de reemplazar.');
    v.estado('bienvenida-lista'); v.plano(MENU, { max: 1.65 }); v.clic('b'); v.estado('scorm'); v.guardaCursor(); v.plano(JUEGO, { alto: 830 }); v.espera(2.4);
    v.texto('Funciona *igual que en tu herramienta*', 'Todo responde igual que en tu herramienta: los botones, las animaciones y las preguntas.');
    v.clic('empezar'); v.estado('planetas'); v.espera(0.4); v.clic('jupiter'); v.estado('jupiter', { pulso: ['dato'] }); v.espera(0.7); v.clic('seguir'); v.estado('pregunta'); v.espera(0.5); v.clic('op'); v.estado('acierto', { pulso: ['op'] }); v.guardaCursor(); v.espera(0.8);
    v.texto('Si sale a la mitad, *no pierde su avance*', 'Si sale a la mitad, no pierde nada: su avance se guarda solo.'); v.plano('nota', { max: 1.5 }); v.foco('nota', { dur: 1.8 }); v.sinFoco();
    v.texto('Al terminar, *la lección se marca sola*', 'Al terminar ve su resultado, la lección se marca como completada, y el curso avanza.');
    v.plano(JUEGO, { alto: 830 }); v.estado('resultado'); v.foco('aro', { dur: 1.4 }); v.sinFoco(); v.estado('terminada'); v.plano('avance', { max: 1.8 }); v.foco('avance', { dur: 1.2 }); v.sinFoco();
    v.texto('Con todo completo, *obtiene su certificado*', 'Y cuando completa todo el curso, puede ver su certificado y guardarlo en PDF.');
    v.clic('certificado'); v.usar('certificado'); v.mundo('hoja', { en: { x: 150, y: 20, w: 1140, h: 900 }, zoom: undefined, max: 1.1 }); v.espera(2.6);
    v.cierre(3.4, 'Y eso es todo. Ya sabes crear, publicar y editar un curso SCORM en Horizontia.'); v.guardar();
};
