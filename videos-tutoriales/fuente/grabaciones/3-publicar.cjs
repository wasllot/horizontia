// Graba los últimos pasos: preguntas frecuentes, avisos, la revisión final y el envío.
const fs = require('fs'), path = require('path'); const { correr } = require('../grabador.cjs'); const id = fs.readFileSync(path.join(__dirname, '../.curso'), 'utf8').trim();
correr({ quien: 'tutor' }, async (g) => {
    const p = g.page; g.empezar('final');
    const sigue = async () => { await p.locator('.am-themeform_footer .am-btn:visible').first().click(); };
    await g.ir(`/curso/editar/faqs/${id}`, '.cr-stepper'); await g.estado('faqs', { pasos: '.cr-stepper', caja: '.cr-course-box', guardar: p.locator('.am-themeform_footer .am-btn:visible').first(), agregar: p.getByText('Agregar FAQ').first() });
    await sigue(); await p.waitForURL(/editar\/noticeboard/); await g.quieta(900); await g.estado('avisos', { pasos: '.cr-stepper', guardar: p.locator('.am-themeform_footer .am-btn:visible').first() });
    await sigue(); await p.waitForURL(/editar\/publish/); await g.quieta(900); await g.alto(860);
    const pz = () => ({ pasos: '.cr-stepper', obligatorio: p.locator('.cr-publish__card').nth(0), recomendado: p.locator('.cr-publish__card').nth(1), c1: p.locator('.cr-checks li').nth(0), c5: p.locator('.cr-publish__card').nth(0).locator('li').last(), estado: '.cr-publish__head .cr-pill', enviar: '[data-testid="publish-btn"]', hecho: '[data-testid="publish-done"]' });
    await g.estado('revision', pz()); await p.click('[data-testid="publish-btn"]'); await p.waitForSelector('[data-testid="publish-done"]'); await g.quieta(900); await g.estado('enviado', pz());
    await g.ir('/gestionar-cursos', 'main, .am-main'); await g.estado('lista', { fila: p.locator('tr, .cr-row, li').filter({ hasText: 'Astronomía para principiantes' }).last(), pastilla: p.getByText('En revisión').last() }); g.guarda();
});
