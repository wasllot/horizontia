// Graba lo que ve el alumno: la lección SCORM en el aula, sus respuestas y el avance del curso.
const fs = require('fs'), path = require('path'); const { correr } = require('../grabador.cjs'); const slug = fs.readFileSync(path.join(__dirname, '../.slug'), 'utf8').trim();
correr({ quien: 'alumno', alto: 800 }, async (g) => {
    const p = g.page; await p.addInitScript(() => { window.LENTO = 2600; }); p.on('response', (r) => { if (/scorm\/progress/.test(r.url())) console.log('  ', r.request().method(), r.status(), (r.request().postData() || '').slice(0, 90)); });
    const f = p.frameLocator('iframe[id^=scorm-iframe]'); const lec = (t) => p.locator('.au-lessons a', { hasText: t }).first();
    const pz = () => ({ lateral: '#au-outline', avance: '.au-progress', a: lec('Bienvenida al curso'), b: lec('El sistema solar'), cabeza: p.locator('.cr-coursedetails_body h1, .cr-coursedetails_body h2').first(), completar: p.getByText('Marcar como completad').first(), marco: '.cr-scorm-frame-wrap', reproductor: '.cr-scorm-player', pantalla: '.cr-scorm-action-btn', pie: '.cr-scorm-footer', nota: '.cr-scorm-hint' });
    g.empezar('aula'); await g.ir('/estudiante/inicio', 'main, .am-main'); const tar = p.locator('main section, main article, main div').filter({ hasText: 'Continúa donde te quedaste' }).filter({ has: p.getByText('Continuar') }).last(); await g.estado('inicio', { tarjeta: tar, continuar: p.getByRole('link', { name: 'Continuar' }).first() }, { max: 860 });
    await g.alto(800); await g.ir(`/aula/${slug}`, '#au-outline'); await p.addStyleTag({ content: '[class*="tutor-ai"],[class*="ai-tutor"],[data-ai-tutor]{display:none!important} .cr-scorm-frame-wrap{height:560px!important;min-height:0!important;overflow:hidden!important} .cr-scorm-frame-wrap iframe{height:560px!important;min-height:0!important}' });
    await p.evaluate(() => { for (const e of document.querySelectorAll('button, a')) if (/^\s*Tutor IA\s*$/.test(e.textContent)) e.style.setProperty('display', 'none', 'important'); });
    await g.estado('bienvenida', pz(), { max: 800 }); await p.getByText('Marcar como completad').first().click(); await g.quieta(1500); await g.estado('bienvenida-lista', pz(), { max: 800 });
    await lec('El sistema solar').click(); await g.quieta(1500); await f.locator('#ir').waitFor(); await p.waitForTimeout(900); await g.estado('scorm', { ...pz(), empezar: f.locator('#ir') }, { max: 800 });
    await f.locator('#ir').click(); await p.waitForTimeout(300); await g.estado('planetas', { ...pz(), fila: f.locator('#fila'), jupiter: f.locator('#fila button').nth(4), dato: f.locator('#dato'), seguir: f.locator('#aq') }, { max: 800 });
    await f.locator('#fila button').nth(4).click(); await g.estado('jupiter', { ...pz(), jupiter: f.locator('#fila button').nth(4), dato: f.locator('#dato'), seguir: f.locator('#aq') }, { max: 800 });
    await f.locator('#aq').click(); await p.waitForTimeout(200); await g.estado('pregunta', { ...pz(), op: f.locator('.op').nth(1), ops: f.locator('#qo') }, { max: 800 });
    await f.locator('.op', { hasText: 'Júpiter' }).click(); await g.estado('acierto', { ...pz(), op: f.locator('.op').nth(1) }, { max: 800 });
    await f.locator('#qt', { hasText: 'caliente' }).waitFor(); await f.locator('.op', { hasText: 'Venus' }).click(); await f.locator('#qt', { hasText: 'anillos' }).waitFor(); await f.locator('.op', { hasText: 'Hielo' }).click(); await f.locator('#qt', { hasText: 'vida' }).waitFor(); await f.locator('.op', { hasText: 'Tierra' }).click(); await f.locator('#p3.on').waitFor();
    await g.estado('resultado', { ...pz(), aro: f.locator('#nota') }, { max: 800 }); await p.waitForTimeout(6500); await g.quieta(1200);
    await p.evaluate(() => { document.querySelectorAll('.modal.show, .modal-backdrop').forEach((e) => e.remove()); }); await g.estado('terminada', { ...pz(), certificado: '[data-testid="cert-link"]' }, { max: 800 });
    console.log('avance', (await p.locator('.au-progress').innerText()).replace(/\s+/g, ' ')); 
    g.guarda();
});
