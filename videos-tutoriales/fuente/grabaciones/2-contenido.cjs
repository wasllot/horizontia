// Graba el constructor de contenido: secciones, tipos de lección, la lección SCORM completa y los errores reales de un paquete mal armado.
const fs = require('fs'), path = require('path'); const { correr } = require('../grabador.cjs');
const M = path.join(__dirname, '../../material'), id = process.env.CURSO || fs.readFileSync(path.join(__dirname, '../.curso'), 'utf8').trim();
correr({ quien: 'tutor' }, async (g) => {
    const p = g.page; const tipo = (n) => p.locator('.cr-type').nth(n);
    const piezas = () => ({ pasos: '.cr-stepper', caja: '.cr-builder', esquema: '.cr-outline', nueva: '.cr-add--section', anadir: p.locator('.cr-add:not(.cr-add--section)').last(), fila: p.locator('.cr-addrow').last(), campo: p.locator('.cr-addrow input').last(), crear: p.locator('.cr-addrow .cr-btn--primary').last(), editor: '.cr-editor', tituloL: '.cr-title-input', estadoL: '.cr-editor__head .cr-pill', tipos: '.cr-types', t0: tipo(0), t1: tipo(1), t2: tipo(2), t3: tipo(3), t4: tipo(4), form: '.cr-form', zona: '.cr-form .cr-drop', suelta: '.cr-dropzone', cargado: '.cr-callout--ok', reemplazar: '.cr-callout label', nombre: p.locator('.cr-drop .cr-hint').first(), error: p.locator('.cr-drop .cr-err').first(), fecha: '.cr-due', cuando: '#due-mode', duracion: '#lesson-duration', cajaDur: p.locator('.cr-field:has(#lesson-duration)'), dias: '#due-days', previa: '.cr-switch', guardar: p.locator('.cr-editor__save .cr-btn--primary'), siguiente: p.locator('.cr-editor__save .cr-btn').first(), resumen: '.cr-stats', leccionA: p.locator('.cr-lesson').nth(0), leccionB: p.locator('.cr-lesson').nth(1), seccion: p.locator('.cr-sec').first(), continuar: p.locator('.am-themeform_footer .am-btn') });
    const nuevaLeccion = async (t) => { await p.locator('.cr-add:not(.cr-add--section)').last().click(); await g.quieta(); await p.locator('.cr-addrow input').last().fill(t); await p.locator('.cr-addrow .cr-btn--primary').last().click(); await g.quieta(700); };
    const elige = async (n) => { await tipo(n).click(); await g.quieta(700); };
    const guardar = async () => { await p.locator('.cr-editor__save .cr-btn--primary').click(); await g.quieta(1500); };
    const pide = (process.env.SOLO || 'contenido,errores').split(',');

    if (pide.includes('contenido')) {
        g.empezar('contenido'); await g.ir(`/curso/editar/content/${id}`, '.cr-builder'); await g.alto(1240); console.log('tipos', await p.locator('.cr-type').allTextContents());
        await g.estado('vacio', piezas());
        await p.locator('.cr-add--section').click(); await g.quieta(); await g.estado('nueva-seccion', piezas());
        await g.teclear('seccion', p.locator('.cr-addrow input').last(), 'Conoce el cielo'); await p.locator('.cr-addrow .cr-btn--primary').last().click(); await g.quieta(700); await g.estado('seccion', piezas());
        await p.locator('.cr-add:not(.cr-add--section)').last().click(); await g.quieta(); await g.estado('nueva-leccion', piezas());
        await g.teclear('leccion', p.locator('.cr-addrow input').last(), 'Bienvenida al curso'); await p.locator('.cr-addrow .cr-btn--primary').last().click(); await g.quieta(800); await g.estado('leccion', piezas());
        console.log('tipos', (await p.locator('.cr-type').allInnerTexts()).map((x) => x.replace(/\n/g, ' | ')));
        for (const [i, n] of [[2, 'test'], [3, 'vivo'], [4, 'tipo-scorm'], [1, 'articulo']]) { await elige(i); await p.waitForTimeout(500); await g.estado(n, piezas()); }
        await g.teclear('articulo', p.locator('.cr-form .note-editable').first(), 'En este curso vas a reconocer planetas y constelaciones a simple vista.', p.locator('.cr-form .note-editable').first()); await g.quieta(600); await g.estado('articulo-escrito', piezas());
        await guardar(); await g.estado('articulo-listo', piezas());
        await nuevaLeccion('El sistema solar'); await g.estado('leccion-b', piezas());
        await elige(4); await g.estado('scorm', piezas());
        await p.setInputFiles('.cr-file', path.join(M, 'sistema-solar-scorm.zip')); await g.quieta(1200); await g.estado('scorm-elegido', piezas());
        await guardar(); await g.estado('scorm-listo', piezas());
        await p.fill('#lesson-duration', '15'); await g.quieta(300); await g.estado('duracion', piezas()); await p.selectOption('#due-mode', 'days'); await p.waitForTimeout(300); await p.fill('#due-days', '7'); await g.quieta(400); await g.estado('fecha', piezas());
        await p.locator('.cr-switch input').check({ force: true }); await g.quieta(300); await g.estado('previa', piezas()); await guardar(); await g.estado('final', piezas()); g.guarda();
    }
    if (pide.includes('errores')) {
        g.empezar('errores'); await g.ir(`/curso/editar/content/${id}`, '.cr-builder'); await g.alto(1240);
        await nuevaLeccion('Las constelaciones'); await elige(4); await g.estado('vacio', piezas());
        await guardar(); await g.estado('sin-archivo', piezas());
        await p.setInputFiles('.cr-file', path.join(M, 'sistema-solar-en-carpeta.zip')); await g.quieta(1200); await g.estado('carpeta-elegida', piezas()); await guardar(); await g.estado('carpeta', piezas());
        await p.setInputFiles('.cr-file', path.join(M, 'sistema-solar-incompleto.zip')); await g.quieta(1200); await guardar(); await g.estado('incompleto', piezas());
        await p.setInputFiles('.cr-file', path.join(M, 'sistema-solar-scorm.zip')); await g.quieta(1200); await g.estado('bueno-elegido', piezas()); await guardar(); await g.estado('bueno', piezas()); g.guarda();
        console.log('errores', await p.locator('.cr-err').allInnerTexts());
        await p.locator('.cr-editor__tools .cr-iconbtn--danger').click(); await g.quieta(1200); console.log('lecciones', await p.locator('.cr-lesson__title').allInnerTexts());
    }
});
