// Graba la edición de un curso publicado: el menú ⋯ → Editar, los pasos ya abiertos, la duración nueva, Reemplazar el paquete y guardar.
const fs = require('fs'), path = require('path'); const { correr } = require('../grabador.cjs');
const M = path.join(__dirname, '../../material'), id = fs.readFileSync(path.join(__dirname, '../.curso'), 'utf8').trim();
correr({ quien: 'tutor' }, async (g) => {
    const p = g.page; g.empezar('editar', process.env.SOLO === 'lista'); const T = 'Astronomía para principiantes';
    const tarjeta = p.locator('li, tr, .cr-card, .cr-course').filter({ hasText: T }).filter({ has: p.locator('.am-itemdropdown') }).last(), menu = tarjeta.locator('.am-itemdropdown > a');
    await g.ir('/gestionar-cursos', 'main, .am-main'); const pl = () => ({ fila: tarjeta, menu, pastilla: tarjeta.locator('.cr-status-wrap').first(), opciones: tarjeta.locator('.am-itemdropdown_list'), editar: tarjeta.locator('.am-itemdropdown_list a', { hasText: 'Editar' }), inscritos: tarjeta.locator('.am-itemdropdown_list a', { hasText: 'Inscritos' }) });
    await g.estado('lista', pl()); await menu.click(); await p.waitForTimeout(500); await g.estado('menu', pl());
    if (process.env.SOLO === 'lista') { const v = JSON.parse(fs.readFileSync(path.join(__dirname, '../capturas/editar-datos.json'), 'utf8')); console.log('solo lista', Object.keys(v.estados).length); return g.une(v); }
    await tarjeta.locator('.am-itemdropdown_list a', { hasText: 'Editar' }).click(); await p.waitForURL(/editar\/details/); await g.quieta(900); await g.limpiar();
    await g.estado('datos', { pasos: '.cr-stepper', caja: '.cr-course-box', p1: p.locator('.cr-stepper li, .cr-stepper a').nth(0), titulo: p.locator('input[type=text]:visible').first(), contenido: p.locator('.cr-stepper a, .cr-stepper button').filter({ hasText: 'Contenido' }).first(), precios: p.locator('.cr-stepper a, .cr-stepper button').filter({ hasText: 'Precios' }).first() });
    await g.ir(`/curso/editar/content/${id}`, '.cr-builder'); await g.alto(1240);
    const pz = () => ({ pasos: '.cr-stepper', caja: '.cr-builder', esquema: '.cr-outline', leccionA: p.locator('.cr-lesson').nth(0), leccionB: p.locator('.cr-lesson').nth(1), editor: '.cr-editor', tituloL: '.cr-title-input', estadoL: '.cr-editor__head .cr-pill', zona: '.cr-drop', cargado: '.cr-callout--ok', reemplazar: p.locator('.cr-callout--ok label'), nombre: p.locator('.cr-drop .cr-hint').first(), duracion: '#lesson-duration', cajaDur: p.locator('.cr-field--narrow').first(), guardar: p.locator('.cr-editor__save .cr-btn--primary'), previa: '.cr-switch', seguir: p.locator('.am-themeform_footer .am-btn:visible').first() });
    await p.locator('.cr-lesson').nth(0).locator('.cr-lesson__main').click(); await g.quieta(700); await g.estado('contenido', pz());
    await p.locator('.cr-lesson').nth(1).locator('.cr-lesson__main').click(); await g.quieta(800); await g.estado('leccion', pz());
    await p.setInputFiles('.cr-file', path.join(M, 'sistema-solar-v2.zip')); await g.quieta(1200); await g.estado('elegido', pz());
    await p.fill('#lesson-duration', '20'); await g.quieta(300); await g.estado('duracion', pz());
    await p.locator('.cr-editor__save .cr-btn--primary').click(); await g.quieta(1800); await g.estado('guardado', pz()); console.log('error?', await p.locator('.cr-err').allInnerTexts());
    await g.ir(`/curso/editar/publish/${id}`, '.cr-publish'); await g.estado('publicado', { pasos: '.cr-stepper', obligatorio: p.locator('.cr-publish__card').nth(0), estado: '.cr-publish__head .cr-pill', enviar: '[data-testid="publish-btn"]', borrador: p.getByRole('button', { name: 'Guardar como borrador' }) }); g.guarda();
});
