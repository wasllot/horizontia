// Graba la página pública del curso como la ve cualquiera, sin cuenta, y la vista previa gratuita de la lección SCORM.
const fs = require('fs'), path = require('path'); const { correr } = require('../grabador.cjs'); const slug = fs.readFileSync(path.join(__dirname, '../.slug'), 'utf8').trim();
correr({ quien: 'visita' }, async (g) => {
    const p = g.page; g.empezar('publica'); await g.ir(`/curso/${slug}`, 'h1'); await p.waitForTimeout(500);
    const pz = () => ({ titulo: 'h1', comprar: p.getByText('Comprar ahora').first(), precio: p.getByText('399.20').first(), plan: p.getByRole('heading', { name: 'Plan de estudios del curso' }).first(), leccion: p.locator('.cr-question').filter({ hasText: 'El sistema solar' }).first(), previa: p.locator('.cr-label-preview').first(), incluye: p.getByText('El curso incluye').first() });
    await g.estado('curso', pz(), { max: 2000 });
    await g.alto(900); await p.locator('.cr-label-preview').first().scrollIntoViewIfNeeded(); await p.locator('.cr-label-preview').first().click(); const f = p.frameLocator('iframe.cr-preview-scorm'); await f.locator('#ir').waitFor(); await p.waitForTimeout(900);
    await g.estado('previa', { ventana: '#videoModal .modal-content', marco: 'iframe.cr-preview-scorm', empezar: f.locator('#ir') }, { max: 900 }); await f.locator('#ir').click(); await p.waitForTimeout(400); console.log('interactúa', await f.locator('#fila button').count()); g.guarda();
});
